<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Notifications\BorrowerConfirmedReceiptNotification;
use App\Notifications\NewOrderNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function getOrders(Request $request)
    {
    $request->validate([
        'status' => 'sometimes|required|in:preparing,sent,received'
    ]);

    if ($request->has('status')) {
        $orders = Order::with('user','items.book')->where('status', $request->status)->get();
    } else {
        $orders = Order::with('user','items.book')->get();
    }

    return response()->json($orders, 200);
    }

    public function getOrdersUser()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
       return response()->json($user->orders()->with('items.book')->get(), 200);
    }
    public function archive()
    {
         /** @var \App\Models\User $user */
         $user = Auth::user();
         $orders=$user->orders()-> 
         where('status',Order::STATUS_RECEIVED)->
         with('items.book')->get();
         return response()->json($orders,200);
    }
    

     public function store(StoreOrderRequest $request)
    {
        $validated = $request->validated();

        $order = DB::transaction(function () use ($validated, $request) 
        {
            $wallet = Wallet::where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $totalPrice = 0;
            $itemsData = [];
            $books = [];

            // 2. Check books availability and calculate prices
            foreach ($validated['items'] as $item) {

                $book = Book::where('id', $item['book_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($book->available_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Not enough available quantity for book: {$book->title}"
                        ],
                    ]);
                }

                $price = (float) $book->price;
                $quantity = $item['quantity'];
                $days = $item['number_of_days'];

                $itemTotal = round($price * $quantity * $days, 2);

                $totalPrice += $itemTotal;

                $itemsData[] = [
                    'book_id'        => $book->id,
                    'quantity'       => $quantity,
                    'number_of_days' => $days,
                    'price'          => $price,
                ];

                $books[] = [
                    'book' => $book,
                    'quantity' => $quantity,
                ];
            }

            $totalPrice = round($totalPrice, 2);

            // 3. Check wallet balance
            if ((float) $wallet->balance < $totalPrice) {
                throw ValidationException::withMessages([
                    'wallet' => ['Insufficient wallet balance.'],
                ]);
            }

            // 4. Create order
            $order = $request->user()->orders()->create([
                'location'     => $validated['location'],
                'payment_info' => $validated['payment_info'],
                'total_price'  => $totalPrice,
            ]);

            // 5. Create order items
            foreach ($itemsData as $item) {
                $save=$order->items()->create($item);

                $save->forceFill([
                 'price'=>$item['price'],
                 'number_of_days'=>$item['number_of_days'],
                ])->save();
            }

            // 6. Move quantities from available to reserved
            foreach ($books as $item) {

                $book = $item['book'];
                $quantity = $item['quantity'];

                $book->decrement('available_quantity', $quantity);
                $book->increment('reserved_quantity', $quantity);
            }

            // 7. Deduct wallet balance
            $balanceBefore = (float) $wallet->balance;
            $balanceAfter = round($balanceBefore - $totalPrice, 2);

            $wallet->update([
                'balance' => $balanceAfter,
            ]);

            $order->forceFill([
                'payment_status' => 'paid'
            ])->save();
            

            // 8. Record wallet transaction
            WalletTransaction::create([
                'wallet_id'      => $wallet->id,
                'order_id'       => $order->id,
                'type'           => 'payment',
                'amount'         => $totalPrice,
                'balance_before' => $balanceBefore,
                'balance_after'  => $balanceAfter,
            ]);

            return $order;
        });

             $owner = User::where('role', 'admin')->first();

             if ($owner) {
            $owner->notify(new NewOrderNotification($order));
          }
        return response()->json([
            'message' => 'Order created successfully.',
            'order' => $order->load('items.book'),
        ], 201);
    }
    
   public function deleteOrder(int $id)
    {
        DB::transaction(function () use ($id) {

        $order = Order::where('user_id', Auth::user()->id)
            ->lockForUpdate()
            ->findOrFail($id);

        if ($order->status !== 'preparing') {
            throw ValidationException::withMessages([
                'order' => ["This order can not be canceled because it has already been {$order->status}."],
            ]);
        }
        $items = $order->items;

        foreach ($items as $item) {

            $book = Book::where('id', $item->book_id)
                ->lockForUpdate()
                ->firstOrFail();

            $book->increment('available_quantity', $item->quantity);
            $book->decrement('reserved_quantity', $item->quantity);
        }

        $wallet = Wallet::where('user_id', $order->user_id)
            ->lockForUpdate()
            ->firstOrFail();

        $balanceBefore = (float) $wallet->balance;
        $balanceAfter = round($balanceBefore + $order->total_price, 2);

        $wallet->update([
            'balance' => $balanceAfter,
        ]);

        WalletTransaction::create([
            'wallet_id'      => $wallet->id,
            'order_id'       => $order->id,
            'type'           => 'refund',
            'amount'         => $order->total_price,
            'balance_before' => $balanceBefore,
            'balance_after'  => $balanceAfter,
        ]);

        $order->delete();
    });

    return response()->json([
        'message' => 'Order cancelled successfully and amount refunded.',
    ]);
    }
    
    public function updateStatus(Request $request, $id)
    {
    $request->validate([
        'status' => ['required', 'in:sent,received'],
    ]);

    $order = DB::transaction(function () use ($request, $id) {

        $order = Order::with('items')
            ->lockForUpdate()
            ->findOrFail($id);

        $next = [
            Order::STATUS_PREPARING => Order::STATUS_SENT,
            Order::STATUS_SENT => Order::STATUS_RECEIVED,
        ];

        $allowed = $next[$order->status] ?? null;

        abort_if(
            $allowed !== $request->status,
            422,
            'Invalid status transition.'
        );

        // Check payment before sending
        if ($request->status === Order::STATUS_SENT) {

            abort_if(
                $order->payment_status !== 'paid',
                422,
                'Cannot send an unpaid order.'
            );

            foreach ($order->items as $item) {

                $book = Book::lockForUpdate()
                    ->findOrFail($item->book_id);

                abort_if(
                    $book->reserved_quantity < $item->quantity,
                    422,
                    "Not enough reserved quantity for book: {$book->title}"
                );

                $book->decrement('quantity', $item->quantity);
                $item->update(['return_date' => now()->addDays($item->number_of_days)]);
                $book->decrement('reserved_quantity', $item->quantity);
            }
        }

        // Check borrower confirmation before receiving
        if ($request->status === Order::STATUS_RECEIVED) {

            abort_if(
                $order->borrower_confirmed_received_at === null,
                422,
                'Borrower has not confirmed receipt yet.'
            );
        }

        $order->update([
            'status' => $request->status,
        ]);

        return $order;
    });

    return new OrderResource(
    $order->load('items.book')
    );
   }

    public function confirmReceipt(Request $request, $id)
    {
    $order = DB::transaction(function () use ($request, $id) {

        $order = Order::where('user_id', $request->user()->id)
            ->lockForUpdate()
            ->findOrFail($id);

        abort_if(
            $order->status !== Order::STATUS_SENT,
            422,
            'Order is not sent yet.'
        );

        abort_if(
            $order->borrower_confirmed_received_at !== null,
            422,
            'Receipt has already been confirmed.'
        );

        $order->update([
            'borrower_confirmed_received_at' => now(),
        ]);

        return $order;
    });

    $owner = User::where('role', 'admin')->firstOrFail();

    $owner->notify(
        new BorrowerConfirmedReceiptNotification(
            $order,
            $request->user()->name
        )
    );

    return response()->json([
        'message' => 'Receipt confirmation sent successfully.',
        'order' => $order,
    ], 200);
}   

}