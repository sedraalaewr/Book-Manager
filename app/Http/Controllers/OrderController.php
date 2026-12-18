<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => ['required', 'in:sent'],
        ]);

        $order = DB::transaction(function () use ($request, $id) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($id);

            $next = [
                Order::STATUS_PREPARING => Order::STATUS_SENT,
            ];

            $allowed = $next[$order->status] ?? null;

            abort_if($allowed !== $request->status, 422, 'Invalid status transition');

            foreach ($order->items as $item) {
                $book = Book::lockForUpdate()->findOrFail($item->book_id);

                abort_if(
                    $book->quantity < $item->quantity,
                    422,
                    "Not enough quantity for book: {$book->title}"
                );

                $book->decrement('quantity', $item->quantity);
            }

            $order->update(['status' => Order::STATUS_SENT]);

            return $order;
        });


        return response()->json($order->load('items.book:id,title,quantity'), 200);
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
 