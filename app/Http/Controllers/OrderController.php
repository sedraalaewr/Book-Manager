<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Book;
use App\Models\Order;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{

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
                'order' => ["This order can not be canceled because it has already been { $order->status}."],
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

}