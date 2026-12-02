<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EditStockMovementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('stockMovement'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'supplier_id' => ['required_if:type,in', 'nullable', 'prohibited_unless:type,in', 'integer', 'exists:suppliers,id'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'movement_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function message(): array
    {
        return[
            'product_id.required' => 'Please select a product.',
            'product_id.exists' => 'The selected product does not exists.',
            'supplier_id.required_if' => 'Please select a supplier for stock in movement.',
            'supplier_id.exists' => 'The selected supplier does not exists.',
            'type.in' => 'Movement type must be in or out.',
            'quantity.required' => 'Please enter the movement quantity.',
            'quantity.integer' => 'Quantity must be a whole number.',
            'quantity.min' => 'Quantity must be greater than zero.',
            'movement_dte.required' => 'please select the movement  date.',
            'attachment.mimes' => 'Attachment must be a PDF or image.',
            'attachment.max' => 'Attachment size must not exceed 5 MB.',
        ];
    } 
}
