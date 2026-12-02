<?php

namespace App\Http\Requests\Teams;

use App\Enums\FonctionMembre;
use App\Enums\RoleConformite;
use App\Enums\TeamRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeamMemberRequest extends FormRequest
{
    /**
     * Chaque champ est facultatif : on peut changer l'accès, le rôle de conformité
     * ou la fonction séparément. Un membre n'a qu'un rôle de conformité : il ne peut donc
     * jamais être à la fois responsable du traitement et DPO (art. 431).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['sometimes', 'required', 'string', Rule::in(array_column(TeamRole::assignable(), 'value'))],
            'role_conformite' => ['sometimes', 'nullable', 'string', Rule::enum(RoleConformite::class)],
            'fonction' => ['sometimes', 'nullable', 'string', Rule::enum(FonctionMembre::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role_conformite.enum' => 'Ce rôle de conformité n\'existe pas.',
            'fonction.enum' => 'Cette fonction n\'existe pas.',
        ];
    }
}
