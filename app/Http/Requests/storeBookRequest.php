<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class storeBookRequest extends FormRequest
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
           'title' => 'required|string|max:255',

            'category_id' => 'required|exists:categories,id',

            'author' => 'required|string|max:255',

            'quantity' => 'required|integer|min:0',

            'price' => 'required|numeric|min:0',

            'description' => 'nullable|string',
            
            'image' =>'nullable|image|mimes:png,jpg,jpeg,gif|max:2048'
        
        ];
    }
}
