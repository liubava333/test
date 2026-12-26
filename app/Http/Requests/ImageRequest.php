<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    public function rules(): array
    {
        // Якщо це оновлення одного фото (PUT)
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            return [
                'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            ];
        }

        // Якщо це масове завантаження нових фото (POST)
        return [
            'images'      => ['required', 'array', 'min:1'],
            'images.*'    => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'to_webp'     => ['nullable', 'boolean'],
            'quality'     => ['nullable', 'integer', 'min:10', 'max:100'],
            'max_width'   => ['nullable', 'integer', 'min:100', 'max:4000'],
            'crop_width'  => ['nullable', 'integer', 'min:50', 'max:4000'],
            'crop_height' => ['nullable', 'integer', 'min:50', 'max:4000'],
        ];
    }

    public function messages(): array
    {
        return [
            'images.required'   => 'Оберіть хоча б одне зображення для завантаження.',
            'images.*.image'    => 'Файл має бути зображенням.',
            'images.*.mimes'    => 'Підтримуються лише формати: jpeg, png, jpg, webp.',
            'images.*.max'      => 'Максимальний розмір одного фото — 2 МБ.',
            'image.required'    => 'Оберіть нове зображення для заміни.',
            'image.image'       => 'Файл має бути зображенням.',
            'image.mimes'       => 'Підтримуються лише формати: jpeg, png, jpg, webp.',
            'image.max'         => 'Максимальний розмір фото — 2 МБ.',
        ];
    }

}
