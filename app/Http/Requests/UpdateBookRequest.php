<?php

namespace App\Http\Requests;

use App\Models\Book;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'sometimes|required| string|max:255',

            'category_id' => 'sometimes|required|exists:categories,id',

            'author' => 'sometimes|required|string|max:255',

           'quantity' => [
           'sometimes', 'required', 'integer',
           'min:' . (Book::find($this->route('id'))?->reserved_quantity ?? 0),
            ],

            'price' => 'sometimes|required|numeric|min:0',

            'description' => 'sometimes|nullable|string',

            'image' => 'sometimes|image|mimes:png,jpg,jpeg,gif|max:2048'
        ];
    }
}
