<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentStoreRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'order_id' => 'required|integer|exists:orders,id',
            'payment_method' => ['required', 'string', Rule::enum(PaymentMethod::class)],
            'payment_details' => 'required|array',
            'payment_details.card_number' => 'required_if:payment_method,' . PaymentMethod::CREDIT_CARD->value . '|string',
            'payment_details.expiry_date' => 'required_if:payment_method,' . PaymentMethod::CREDIT_CARD->value . '|string',
            'payment_details.cvv' => 'required_if:payment_method,' . PaymentMethod::CREDIT_CARD->value . '|string',
            'payment_details.paypal_email' => 'required_if:payment_method,' . PaymentMethod::PAYPAL->value . '|email',
            'payment_details.transaction_id' => 'nullable|string',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'order_id.required' => 'The order ID is required.',
            'order_id.exists' => 'The specified order does not exist.',
            'payment_method.required' => 'The payment method is required.',
            'payment_method.enum' => 'The payment method must be one of: ' . PaymentMethod::valuesAsString() . '.',
            'payment_details.required' => 'Payment details are required.',
            'payment_details.card_number.required_if' => 'Card number is required for credit card payments.',
            'payment_details.expiry_date.required_if' => 'Expiry date is required for credit card payments.',
            'payment_details.cvv.required_if' => 'CVV is required for credit card payments.',
            'payment_details.paypal_email.required_if' => 'PayPal email is required for PayPal payments.',
            'payment_details.paypal_email.email' => 'PayPal email must be a valid email address.',
        ];
    }
}
