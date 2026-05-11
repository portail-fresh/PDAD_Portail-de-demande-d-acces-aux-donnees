<?php

namespace App\DBAL\Types;

use Doctrine\DBAL\Types\StringType;

/**
 * Custom Doctrine type for representing status as an ENUM.
 */
class DocumentContextType extends StringType
{
    public const MESSAGE = 'message';
    public const PUBLICATION = 'publication';
    public const DECISION = 'decision';
    public const EVALUATION = 'evaluation';
    public const COHORT_DOCUMENT_SPACE = 'cohort_document_space';
    public const APPLICATION_DOCUMENT_SPACE = 'application_document_space';
    public const COHORT = 'cohort';
    public const OTHER = 'other';

    /**
     * Retourne tous les contextes disponibles.
     */
    public static function all(): array
    {
        return [
            self::MESSAGE,
            self::PUBLICATION,
            self::DECISION,
            self::EVALUATION,
            self::COHORT_DOCUMENT_SPACE,
            self::APPLICATION_DOCUMENT_SPACE,
            self::OTHER,
        ];
    }
}
