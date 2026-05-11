<?php

namespace App\DBAL\Types;

use Doctrine\DBAL\Types\IntegerType;

/**
 * Custom Doctrine type for representing status as an ENUM.
 */
class ApplicationStatusesType extends IntegerType
{
    public const ENUM_APPLICATION_STATUSES_TYPE = 'enum_application_statuses';

    // Définition des statuts
    public const NEW_DEMAND = 1;
    public const INSTRUCTION = 2;
    public const SUBMITTED = 3;
    public const UNDER_REVIEW = 4;
    public const INQUIRY_REQUESTED = 5;
    public const REJECTED = 6;
    public const APPROVED = 7;
    public const DATA_ACCESSIBLE = 8;
    public const DATA_TRANSMITTED= 10;

    // Traductions en français
    protected static $labels = [
        self::NEW_DEMAND => 'Nouvelle demande',
        self::INSTRUCTION => 'En instruction',
        self::SUBMITTED => 'Soumis',
        self::UNDER_REVIEW => 'En évaluation',
        self::INQUIRY_REQUESTED => 'Complément(s) demandé(s)',
        self::REJECTED => 'Refusée',
        self::APPROVED => 'Validée',
        self::DATA_ACCESSIBLE => 'Accès aux données',
        self::DATA_TRANSMITTED => 'Données transmises',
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
        return self::ENUM_APPLICATION_STATUSES_TYPE;
    }
}