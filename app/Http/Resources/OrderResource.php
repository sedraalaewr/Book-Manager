<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
        'id'             => $this->id,
        'location'       => $this->location,
        'payment_info'   => $this->payment_info,
        'payment_status' => $this->payment_status,
        'status'         => $this->status,
        'total_price'    => (float) $this->total_price,
        'borrower_confirmed_received_at' => $this->borrower_confirmed_received_at,
        'create_at'       => $this->created_at->format('Y-m-d'),
        'items'           => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
            'book_id'     => $item->book_id,
            'title'       => $item->book->title,
            'quantity'    => $item->quantity,
            'price'       => (float) $item->price,
            'number_of_days' => $item->number_of_days,
            'subtotal'    => round($item->price * $item->number_of_days * $item->quantity, 2),
            'return_date' => $item->return_date?->toDateString(),
        ])),
    ];
    }
}
