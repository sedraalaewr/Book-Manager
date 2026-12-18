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
        'status'         => $this->status,
        'payment_status' => $this->payment_status,
        'total_price'    => (float) $this->total_price,
        'location'       => $this->location,
        'payment_info'   => $this->payment_info,
        'created_at'     => $this->created_at,
        'borrower_confirmed_received_at' => $this->borrower_confirmed_received_at,
        'items'          => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
            'book_id'     => $item->book_id,
            'title'       => $item->book->title,
            'quantity'    => $item->quantity,
            'price'       => (float) $item->price,
            'number_of_days' => $item->number_of_days,
            'subtotal'    => round($item->price * $item->number_of_days * $item->quantity, 2),
            'return_date' => $item->return_date->toDateString(),
        ])),
    ];
    }
}
