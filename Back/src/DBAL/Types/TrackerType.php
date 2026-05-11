<?php

namespace App\DBAL\Types;

use Doctrine\DBAL\Types\IntegerType;

/**
 * Custom DBAL type for tracker types
 */
class TrackerType extends IntegerType
{
    public const ENUM_TRACKER_TYPE = 'tracker_type';

    // Définition des types
    public const COMMENT = 1;
    public const RESPONSE = 2;
    public const ADMIN_ASSIGNMENT = 3;
    public const INSTRUCTION_ASSIGNMENT = 4;
    public const EVALUATION_ASSIGNMENT = 5;
    public const PROVISION_ASSIGNMENT = 6;
    public const EVALUATION = 7;
    public const DECISION = 8;
    public const SUPPLEMENT_REQUIREMENT = 9;
    public const SEND_TO_EVALUATION = 10;
    public const ELIGIBILITY_STUDY = 11;
    public const UPLOAD_DOCUMENT = 12;
    public const CONFIRM_DATA_TRASMITTED = 13;

    protected static $labels = [
        self::COMMENT => 'comment',
        self::RESPONSE => 'response',
        self::ADMIN_ASSIGNMENT => 'admin_assignment',
        self::INSTRUCTION_ASSIGNMENT => 'instruction_assignment',
        self::EVALUATION_ASSIGNMENT => 'evaluation_assignment',
        self::PROVISION_ASSIGNMENT => 'provision_assignment',
        self::EVALUATION => 'evaluation',
        self::DECISION => 'decision',
        self::SUPPLEMENT_REQUIREMENT => 'supplement_requirement',
        self::SEND_TO_EVALUATION => 'send_to_evaluation',
        self::ELIGIBILITY_STUDY => 'eligibility_study',
        self::UPLOAD_DOCUMENT => 'upload_document',
        self::CONFIRM_DATA_TRASMITTED => 'confirm_data_transmitted',
    ];

    /**
     * Récupère les choix des trackers sous forme de tableau.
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
        return self::ENUM_TRACKER_TYPE;
    }
}
