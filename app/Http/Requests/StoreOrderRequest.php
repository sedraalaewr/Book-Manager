<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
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
        'location'               => ['required', 'string', 'max:255'],
        'payment_info'           => ['required', 'string', 'max:255','in:wallet'],
        'items'                  => ['required', 'array', 'min:1', 'max:20'],
        'items.*.book_id'        => ['required', 'integer', 'distinct', 'exists:books,id'],
        'items.*.quantity'       => ['required', 'integer', 'min:1', 'max:10'],
        'items.*.number_of_days' => ['required', 'integer', 'min:1','max:30'],
    ];
    }
}
