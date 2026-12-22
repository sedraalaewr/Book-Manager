<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function borrowedBooks(Request $request)
    {
        $request->validate([
            'from' => 'required|date',
            'to'   => 'required|date|after_or_equal:from',
        ]);

        $orders = Order::with('items.book')
            ->whereIn('status', [Order::STATUS_SENT, Order::STATUS_RECEIVED])
            ->whereDate('created_at', '>=', $request->from)
            ->whereDate('created_at', '<=', $request->to)
            ->get();

        $total = 0;
        $books = [];

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $title = $item->book->title;

                if (! isset($books[$title])) {
                    $books[$title] = 0;
                }

                $books[$title] += $item->quantity;
                $total += $item->quantity;
            }
        }

        arsort($books); // الأكثر استعارة أولاً

        return response()->json([
            'total_borrowed' => $total,
            'books'          => $books,
        ], 200);
    }

    public function orders(Request $request)
    {
        $request->validate([
            'from' => 'required|date',
            'to'   => 'required|date|after_or_equal:from',
        ]);

        $orders = Order::whereDate('created_at', '>=', $request->from)
            ->whereDate('created_at', '<=', $request->to)
            ->get();

        return response()->json([
            'total_orders' => $orders->count(),
            'preparing'    => $orders->where('status', Order::STATUS_PREPARING)->count(),
            'sent'         => $orders->where('status', Order::STATUS_SENT)->count(),
            'received'     => $orders->where('status', Order::STATUS_RECEIVED)->count(),
            'total_amount' => $orders->sum('total_price'),
        ], 200);
    }
}
 