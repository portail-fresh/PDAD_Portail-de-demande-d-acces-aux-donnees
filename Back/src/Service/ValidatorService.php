<?php

namespace App\Service;


use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

class ValidatorService
{
    public function __construct(
        private TranslatorInterface $translator
    ) {
    }
    /**
     * Cette fonction permet la validation par champ selon la règle définie pour chacun
     *
     * @param mixed $value
     * @param string $fieldName
     * @param array $rules
     * @return void
     */
    public function validateField(mixed $value, string $fieldName, array $rules = []): void
    {
        // Récupérer le label
        $label = $rules['label'] ?? $fieldName;

        foreach ($rules as $rule => $ruleValue) {
            // ignorer la clé label
            if ($rule === 'label') {
                continue;
            }
            switch ($rule) {
               
                case 'digits':
                    if ($ruleValue && !ctype_digit((string)$value)) {
                        throw new BadRequestHttpException($this->translator->trans('validation.only_digits', ['%label%' => $label]));

                    }
                    break;

                case 'minLength':
                    if (mb_strlen((string)$value, 'UTF-8') < $ruleValue) {
                        throw new BadRequestHttpException($this->translator->trans('validation.min_length', ['%label%' => $label, '%ruleValue%' => $ruleValue]));

                    }
                    break;

                case 'maxLength':
                    if (mb_strlen((string)$value, 'UTF-8') > $ruleValue) {
                        throw new BadRequestHttpException($this->translator->trans('validation.max_length', ['%label%' => $label, '%ruleValue%' => $ruleValue]));

                    }
                    break;

                case 'no_special_chars':
                if ($ruleValue && !preg_match("/^[\p{L}\-']+$/u", $value)) {
                    throw new BadRequestHttpException($this->translator->trans('validation.no_special_chars', ['%label%' => $label]));

                }
                break;
            }
        } 

    }


}
