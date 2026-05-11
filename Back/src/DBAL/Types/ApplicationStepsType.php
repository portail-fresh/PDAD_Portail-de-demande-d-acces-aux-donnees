<?php

namespace App\DBAL\Types;

use Doctrine\DBAL\Types\IntegerType;


/**
 * Custom Doctrine type for representing step as an ENUM.
 */
class ApplicationStepsType extends IntegerType
{
    public const ENUM_APPLICATION_STEPS_TYPE = 'enum_application_steps';

    // Définition des statuts
    public const STEP_ONE = 1;
    public const STEP_TWO = 2;
    public const STEP_THREE = 3;
    public const STEP_FOUR = 4;
    public const STEP_FIVE = 5;
    public const STEP_SIX = 6;

    // Traductions en français
    protected static $labels = [
        self::STEP_ONE => 'Création de la demande',
        self::STEP_TWO => "Etude d'éligibilité",
        self::STEP_THREE => 'Instruction de la demande',
        self::STEP_FOUR => 'Evaluation de la demande',
        self::STEP_FIVE => 'Avis sur la demande',
        self::STEP_SIX => 'Mise à disposition des données et suivi'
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
        return self::ENUM_APPLICATION_STEPS_TYPE;
    }
}
