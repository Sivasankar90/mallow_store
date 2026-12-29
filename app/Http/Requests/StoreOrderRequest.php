<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $headerKey = $this->header('Idempotency-Key');

        if ($this->filled('customer_email')) {
            $this->merge([
                'customer_email' => strtolower(trim((string) $this->input('customer_email'))),
            ]);
        }

        if ($this->filled('customer_name')) {
            $this->merge([
                'customer_name' => trim((string) $this->input('customer_name')),
            ]);
        }

        if (! $this->filled('idempotency_key') && is_string($headerKey) && trim($headerKey) !== '') {
            $this->merge([
                'idempotency_key' => trim($headerKey),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_email' => ['required', 'string', 'email', 'max:255'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'counter_name' => ['nullable', 'string', 'max:50'],
            'amount_paid' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct:ignore_case', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_email.required' => 'Customer email is required.',
            'customer_email.email' => 'Please enter a valid customer email address.',
            'items.required' => 'Please add at least one product to the order.',
            'items.min' => 'Please add at least one product to the order.',
            'items.*.product_id.required' => 'Please select a product for every row.',
            'items.*.product_id.distinct' => 'Each product can only appear once per order.',
            'items.*.product_id.exists' => 'One of the selected products does not exist.',
            'items.*.quantity.required' => 'Quantity is required for every product row.',
            'items.*.quantity.integer' => 'Quantity must be a whole number.',
            'items.*.quantity.min' => 'Quantity must be at least 1.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('customer_email') || $this->filled('customer_name')) {
                    return;
                }

                $email = (string) $this->input('customer_email');
                if (! Customer::where('email', $email)->exists()) {
                    $validator->errors()->add(
                        'customer_name',
                        'Customer name is required for a new email address.'
                    );
                }
            },
        ];
    }
}
