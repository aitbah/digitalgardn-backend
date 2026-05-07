<?php

namespace App\Http\Requests\Admin;

use App\Constants\TableStates\UserRoleState;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation pour la creation d'une langue
 */
class StoreLangueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRoleState::ADMIN;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255', 'unique:langues,nom'],
        ];
    }
}
