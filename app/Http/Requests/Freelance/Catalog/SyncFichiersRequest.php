<?php

namespace App\Http\Requests\Freelance\Catalog;

use App\Constants\TableStates\UserRoleState;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Requete pour gestion des fichiers de services
 */
class SyncFichiersRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role === UserRoleState::FREELANCE;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $serviceId = $this->route('service')?->id;

        return [
            'existing_fichiers' => ['sometimes', 'array'],
            'existing_fichiers.*' => [
                'integer',
                Rule::exists('service_fichiers', 'id')->where('service_id', $serviceId),
            ],
            'existing_fichiers_order' => ['sometimes', 'array'],
            'existing_fichiers_order.*' => ['integer', 'min:0', 'max:9'],
            'fichiers' => ['sometimes', 'array'],
            'fichiers.*' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'fichiers_order' => ['sometimes', 'array'],
            'fichiers_order.*' => ['integer', 'min:0', 'max:9'],
        ];
    }

    /**
     * Configure the validator instance to add custom validation rules after the default ones.
     */
    public function withValidator($validator): void
    {
        // Valide que le total des fichiers (existants + nouveaux) est entre 1 et 10
        $validator->after(function ($validator) {
            $existingCount = count($this->input('existing_fichiers', []));
            $newCount = count($this->file('fichiers', []));
            $total = $existingCount + $newCount;
            // Si le total est inferieur a 1, ajoute une erreur de validation pour le champ "fichiers" indiquant que c'est requis
            if ($total < 1) {
                $validator->errors()->add('fichiers', 'validation.required');
            }
            // Si le total est superieur a 10, ajoute une erreur de validation pour le champ "fichiers" indiquant que le nombre maximum de fichiers est depasse
            if ($total > 10) {
                $validator->errors()->add('fichiers', 'validation.max.array');
            }
        });
    }
}
