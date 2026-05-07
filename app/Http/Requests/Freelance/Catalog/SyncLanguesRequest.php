<?php

namespace App\Http\Requests\Freelance\Catalog;

use App\Constants\TableStates\UserRoleState;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Requete pour gestion des langues du freelance
 */
class SyncLanguesRequest extends FormRequest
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
        return [
            'langues' => ['required', 'array', 'min:1', 'max:5'],
            'langues.*' => [
                'required',
                'integer',
                // Pas de doublons
                'distinct',
                // Langue doit exister
                'exists:langues,id',
            ],
        ];
    }
}
