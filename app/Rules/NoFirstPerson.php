<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NoFirstPerson implements ValidationRule
{
    /**
     * Valida que la anamnesis se redacte en tercera persona o como síntoma.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $patterns = [
            '/^\s*(yo\s)/i',
            '/^\s*tengo\s/i',
            '/^\s*me\s+(duele|duelen|siento|encuentro|molesta|molestan)\s/i',
            '/^\s*siento\s/i',
            '/^\s*sufro\s/i',
            '/^\s*estoy\s/i',
            '/\btengo\b/i',
            '/\bme duele\b/i',
            '/\bme siento\b/i',
            '/\bsufro de\b/i',
            '/\bmi enfermedad\b/i',
            '/\byo tengo\b/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value) === 1) {
                $fail('La anamnesis debe redactarse en tercera persona (ej: "paciente refiere dolor de cabeza") o como síntoma (ej: "cefalea intensa"). No use primera persona.');

                return;
            }
        }
    }
}
