<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveStudentRating extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'company';
    }

    public function rules(): array
    {
        return ['score' => 'required|integer|between:1,5'];
    }

    public function messages(): array
    {
        return ['score' => 'Choisissez une note de 1 à 5 étoiles.'];
    }
}
