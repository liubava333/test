<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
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
            'email'        => 'required|email|max:255',
//            'address'      => 'required|string|min:10|max:500',
//            'stripe_token' => 'required|string',
            'amount' => 'required|numeric|min:0.01',
        ];
    }
    /**
     * (Опционально) Кастомные сообщения об ошибках на понятном языке.
     */
    public function messages(): array
    {
        return [
            'email.required'        => 'Поле Email обязательно для заполнения.',
            'email.email'           => 'Введите корректный адрес электронной почты.',
//            'address.required'      => 'Укажите адрес доставки.',
//            'address.min'           => 'Адрес должен быть не короче 10 символов.',
//            'stripe_token.required' => 'Ошибка платежной системы: отсутствует токен карты.',
            'amount.required' => 'Сумма заказа не может быть пустой.',
        ];
    }
}
