<?php

namespace App\Http\Requests\Admin;

use App\Constants\TableStates\UserRoleState;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation pour la modification d'une langue
 */
class UpdateLangueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRoleState::ADMIN;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255', 'unique:langues,nom,' . $this->route('langue')->id],
        ];
    }
}
