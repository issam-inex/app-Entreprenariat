<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendApplicationMessage extends FormRequest
{
    public function rules(): array
    {
        return ['body' => 'required|string|max:2000'];
    }

    public function messages(): array
    {
        return [
            'body.required' => 'Écrivez un message avant de l’envoyer.',
            'body.max' => 'Le message est limité à 2 000 caractères.',
        ];
    }
}
