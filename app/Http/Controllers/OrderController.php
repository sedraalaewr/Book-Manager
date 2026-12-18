<?php

namespace App\Http\Controllers;

use App\Http\Resources\OrderResource;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Notifications\BorrowerConfirmedReceiptNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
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

    public function updatePayment(Request $request, $id)
    {
    $request->validate([
        'payment_status' => ['required', 'in:paid'],
    ]);

    $order = DB::transaction(function () use ($id) {
        $order = Order::lockForUpdate()->findOrFail($id);

        abort_if(
            $order->status !== Order::STATUS_RECEIVED,
            422,
            'Payment can only be updated after the order is received'
        );

        abort_if(
            $order->payment_status !== Order::PAYMENT_UNPAID,
            422,
            'Order is already paid'
        );

        $order->update(['payment_status' => Order::PAYMENT_PAID]);

        return $order;
    });

    return response()->json($order, 200);
    }

}
 