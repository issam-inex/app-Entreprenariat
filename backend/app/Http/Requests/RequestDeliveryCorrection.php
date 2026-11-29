<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RequestDeliveryCorrection extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'company';
    }

    public function rules(): array
    {
        return ['reason' => 'required|string|max:2000'];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Indiquez ce que l’étudiant doit corriger.',
            'reason.max' => 'Le motif est limité à 2 000 caractères.',
        ];
    }
}
