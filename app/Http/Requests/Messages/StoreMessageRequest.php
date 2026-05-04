<?php

namespace App\Http\Requests\Messages;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Requete pour envoyer un message dans une conversation
 */
class StoreMessageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Contenu texte optionnel si un fichier est joint
            'content' => ['nullable', 'string', 'max:5000'],
            // Fichier joint optionnel, 50 Mo max
            // mimes : types autorises pour les livraisons (documents, archives, images, videos)
            'fichier' => [
                'nullable',
                'file',
                'max:51200',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip,rar,7z,tar,gz,png,jpg,jpeg,gif,webp,mp4,mov,mp3,wav',
            ],
        ];
    }

    /**
     * Validation croisee : au moins un contenu ou un fichier est requis
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (!$this->filled('content') && !$this->hasFile('fichier')) {
                $validator->errors()->add('content', 'validation.required');
            }
        });
    }
}
