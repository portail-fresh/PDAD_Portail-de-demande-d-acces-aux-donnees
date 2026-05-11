<?php

namespace App\DBAL\Types;

use Doctrine\DBAL\Types\IntegerType;

/**
 * Custom Doctrine type for representing publication type as an ENUM.
 */
class PublicationType extends IntegerType
{
    public const ENUM_PUBLICATION_TYPE = 'enum_publication_type';

    // Définition des publication type
    public const COMMENT = 1;
    public const RESPONSE = 2;

    // Traductions en français
    protected static $labels = [
        self::COMMENT => 'comment',
        self::RESPONSE => "response",
    ];

    /**
     * Récupère les choix des statuts sous forme de tableau.
     *
     * @return array<int, string>
     */
    public static function getChoices(): array
    {
        return static::$labels;
    }

    /**
     * Récupère le libellé correspondant à une valeur donnée.
     *
     * @param int $value
     * @return string
     */
    public static function getLabel(int $value): string
    {
        return self::$labels[$value] ?? (string) $value;
    }

    public function getName(): string
    {
        return self::ENUM_PUBLICATION_TYPE;
    }
}
