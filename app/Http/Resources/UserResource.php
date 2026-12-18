<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return[

            'id'          => $this->id,
            'name'        => $this->name,
            'phone'       => $this->phone,
            'wallet'      => $this->whenLoaded('wallet', fn () => [
            'id'          => $this->wallet->id,
            'balance'     => (float) $this->wallet->balance,
            ]),
        ];
    }
}
