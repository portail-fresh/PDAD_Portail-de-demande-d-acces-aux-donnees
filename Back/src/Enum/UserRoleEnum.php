<?php

namespace App\Enum;

enum UserRoleEnum: string
{
    case ROLE_RESEARCHER = 'ROLE_RESEARCHER';
    case ROLE_OPERATOR = 'ROLE_OPERATOR';
    case ROLE_ADMIN = 'ROLE_ADMIN';
    case ROLE_SUPERADMIN = 'ROLE_SUPERADMIN';



    public function getLabels(): array
    {
        return match ($this) {
            self::ROLE_RESEARCHER => [
                'en' => 'researcher',
                'fr' => 'chercheur',
            ],
            self::ROLE_OPERATOR => [
                'en' => 'operator',
                'fr' => 'intervenant',
            ],
            self::ROLE_ADMIN => [
                'en' => 'administrator',
                'fr' => 'administrateur',
            ],
            self::ROLE_SUPERADMIN => [
                'en' => 'super administrator',
                'fr' => 'super administrateur',
            ],
        };
    }
}
