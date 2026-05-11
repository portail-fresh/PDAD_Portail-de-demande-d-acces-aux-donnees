<?php

namespace App\DBAL\Types;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\StringType;

/**
 * Custom Doctrine type for representing roles as an ENUM.
 */
class UserRoleType extends StringType
{
    public const ENUM_ROLES_METHOD = 'enumRoles';

    // Définition des rôles
    public const ROLE_SUPERADMIN = 'ROLE_SUPERADMIN';
    public const ROLE_ADMIN = 'ROLE_ADMIN';
    public const ROLE_RESEARCHER = 'ROLE_RESEARCHER';
    public const ROLE_DATA_MANAGER = 'ROLE_DATA_MANAGER';
    public const ROLE_OPERATOR = 'ROLE_OPERATOR';

    // Associating roles with labels
    protected static $choices = [
        self::ROLE_SUPERADMIN => 'Super Administrateur',
        self::ROLE_ADMIN => 'Administrateur',
        self::ROLE_RESEARCHER => 'Chercheur',
        self::ROLE_DATA_MANAGER => 'Data Manager',
        self::ROLE_OPERATOR => 'Intervenant',
    ];

    // Déclaration SQL de l'énumération des rôles
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return "ENUM('ROLE_ADMIN', 'ROLE_SUPERADMIN', 'ROLE_RESEARCHER', 'ROLE_DATA_MANAGER', 'ROLE_OPERATOR')";
    }

    /**
     * Récupère les choix des rôles sous forme de tableau.
     *
     * @return string[]
     */
    public static function getArrayChoices(): array
    {
        return static::$choices;
    }

    /**
     * @return string[]
     */
    public static function getArrayFlipChoices(): array
    {
        return array_flip(static::$choices);
    }

    /**
     * Convertir la valeur d'un rôle en valeur de base de données.
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): string
    {
        // Vérifier que la valeur est un rôle valide
        if (!in_array($value, array_keys(self::$choices), true)) {
            throw new \InvalidArgumentException('Rôle invalide');
        }

        return $value;
    }

    public function getName(): string
    {
        return self::ENUM_ROLES_METHOD;
    }
}
