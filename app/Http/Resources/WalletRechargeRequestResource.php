<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletRechargeRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
                'id'           => $this->id,
                'user_id'      => $this->user_id,
                'amount'       => $this->amount,
                'status'       => $this->status,
                'create_at'    => $this->created_at->format('Y-m-d'),
                'User'         =>new UserResource($this->whenLoaded('user')) 
        ];
    }
}
