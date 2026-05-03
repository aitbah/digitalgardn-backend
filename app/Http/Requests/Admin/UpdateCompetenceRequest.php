<?php

namespace App\Http\Requests\Admin;

use App\Constants\TableStates\UserRoleState;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation pour la modification d'une competence
 */
class UpdateCompetenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRoleState::ADMIN;
    }

    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', 'exists:competences,id'],
            'nom' => ['required', 'string', 'max:255', 'unique:competences,nom,' . $this->route('competence')->id],
            'description' => ['nullable', 'string', 'max:500'],
            'icone' => ['nullable', 'string', 'max:255'],
            'ordre' => ['nullable', 'integer', 'min:0'],
            'est_active' => ['boolean'],
        ];
    }
}
