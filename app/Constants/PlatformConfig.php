<?php

namespace App\Constants;

use App\Constants\TableStates\UserRoleState;
use App\Models\User;

/**
 * Configuration generale de la plateforme
 */
class PlatformConfig
{
    // Taux de commission de la plateforme sur chaque commande (10%)
    public const COMMISSION_RATE = 0.1;

    /**
     * Retourne l'utilisateur proprietaire de la plateforme identifie par son email
     */
    public static function getOwner(): ?User
    {
        return User::where('role', UserRoleState::ADMIN)->where('email', config('app.owner_email'))->first();
    }
}
