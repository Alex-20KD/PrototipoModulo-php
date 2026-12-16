<?php

namespace App\Modules\Triage\Support;

/**
 * Catálogos y normalización de las secciones del Formulario 002:
 * antecedentes familiares y revisión actual de órganos y sistemas.
 */
class ClinicalSections
{
    public const FAMILY_CONDITIONS = [
        'cardiopatias' => 'Cardiopatías',
        'diabetes' => 'Diabetes',
        'hta' => 'HTA',
        'cancer' => 'Cáncer',
        'tuberculosis' => 'Tuberculosis',
        'mentales' => 'Enf. Mentales',
    ];

    public const FAMILY_VALUES = ['si', 'no'];

    public const ROS_SYSTEMS = [
        'sentidos' => 'Órganos de los Sentidos',
        'respiratorio' => 'Respiratorio',
        'cardiovascular' => 'Cardiovascular',
        'digestivo' => 'Digestivo',
        'genitourinario' => 'Genito Urinario',
        'musculoesqueletico' => 'Músculo Esquelético',
        'endocrino' => 'Endocrino',
        'hemolinfatico' => 'Hemo Linfático',
        'nervioso' => 'Nervioso',
    ];

    public const ROS_VALUES = ['sin_patologia', 'alterado'];

    /**
     * Conserva únicamente las claves conocidas con un valor permitido.
     *
     * @return array<string, string>
     */
    public static function filterFamily(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $result = [];

        foreach (array_keys(self::FAMILY_CONDITIONS) as $key) {
            if (isset($value[$key]) && in_array($value[$key], self::FAMILY_VALUES, true)) {
                $result[$key] = $value[$key];
            }
        }

        return $result;
    }

    /**
     * Conserva únicamente las claves conocidas con un valor permitido.
     *
     * @return array<string, string>
     */
    public static function filterRos(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $result = [];

        foreach (array_keys(self::ROS_SYSTEMS) as $key) {
            if (isset($value[$key]) && in_array($value[$key], self::ROS_VALUES, true)) {
                $result[$key] = $value[$key];
            }
        }

        return $result;
    }
}
