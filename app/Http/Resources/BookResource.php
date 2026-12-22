<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
       return [
          'id' => $this->id,
          'title' => $this->title,
          'author' => $this->author,
          'quantity' => $this->quantity,
          'price' => (float) $this->price,
          'description' => $this->description,
          'available_quantity' => $this->available_quantity,
          'image_url' => $this->image_url,
          'category' => $this->whenLoaded('category', fn () => [
           'name' => $this->category->name,
          ]),
       ];
    } 

}
