<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendApplicationMessage extends FormRequest
{
    public function rules(): array
    {
        return [
            'body' => 'required_without:attachment|nullable|string|max:2000',
            'attachment' => 'nullable|file|max:2048|extensions:pdf,png,jpg,jpeg,webp,docx,xlsx,pptx|mimes:pdf,png,jpg,jpeg,webp,docx,xlsx,pptx',
        ];
    }

    public function messages(): array
    {
        return [
            'body.required_without' => 'Écrivez un message ou ajoutez une pièce jointe.',
            'body.max' => 'Le message est limité à 2 000 caractères.',
            'attachment.max' => 'La pièce jointe est limitée à 2 Mo.',
            'attachment.uploaded' => 'Impossible d’envoyer la pièce jointe.',
            'attachment.mimes' => 'Choisissez un fichier PDF, PNG, JPG, WebP, DOCX, XLSX ou PPTX.',
            'attachment.extensions' => 'Choisissez un fichier PDF, PNG, JPG, WebP, DOCX, XLSX ou PPTX.',
        ];
    }
}
