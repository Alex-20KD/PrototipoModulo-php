<?php

namespace App\Modules\Triage\Support;

use App\Rules\NoFirstPerson;

class ClinicalAttentionRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'anamnesis' => ['required', 'string', 'min:10', 'max:5000', new NoFirstPerson],
            'physical_exam' => ['nullable', 'string', 'max:2000'],
            'diagnoses' => ['required', 'array', 'min:1', 'max:10'],
            'diagnoses.*.cie10_code' => ['required', 'string', 'exists:triage_cie10,code'],
            'diagnoses.*.diagnosis_type' => ['required', 'in:presuntivo_ingreso,definitivo_ingreso,presuntivo_alta,definitivo_alta'],
            'diagnoses.*.is_primary' => ['sometimes', 'boolean'],
            'ant_hta' => ['required', 'boolean'],
            'ant_hta_years' => ['nullable', 'integer', 'min:1', 'max:100'],
            'ant_hta_treatment' => ['nullable', 'boolean'],
            'ant_hta_medication' => ['nullable', 'string', 'max:200'],
            'ant_dm' => ['required', 'boolean'],
            'ant_dm_years' => ['nullable', 'integer', 'min:1', 'max:100'],
            'ant_dm_treatment' => ['nullable', 'boolean'],
            'ant_dm_medication' => ['nullable', 'string', 'max:200'],
            'ant_chronic' => ['nullable', 'array'],
            'ant_chronic.*' => ['in:tiroides,vih,ets,psiquiatrica,cancer,cardiopatia,otra'],
            'ant_chronic_other' => ['nullable', 'string', 'max:300'],
            'ant_observations' => ['nullable', 'string', 'max:2000'],
            'ant_family' => ['nullable', 'array'],
            'ant_family.*' => ['in:si,no'],
            'ant_family_other' => ['nullable', 'string', 'max:300'],
            'ros' => ['nullable', 'array'],
            'ros.*' => ['in:sin_patologia,alterado'],
            'ros_notes' => ['nullable', 'string', 'max:2000'],
            'prescriptions' => ['nullable', 'array', 'max:20'],
            'prescriptions.*.generic_name' => ['required_with:prescriptions', 'string', 'max:200'],
            'prescriptions.*.concentration' => ['required_with:prescriptions', 'string', 'max:100'],
            'prescriptions.*.form' => ['required_with:prescriptions', 'string', 'max:100'],
            'prescriptions.*.quantity' => ['required_with:prescriptions', 'integer', 'min:1', 'max:1000'],
            'prescriptions.*.indications' => ['required_with:prescriptions', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'anamnesis.required' => 'La anamnesis es obligatoria.',
            'anamnesis.min' => 'La anamnesis debe tener al menos 10 caracteres.',
            'anamnesis.max' => 'La anamnesis no debe superar los 5000 caracteres.',
            'physical_exam.max' => 'El examen físico no debe superar los 2000 caracteres.',
            'diagnoses.required' => 'Debe registrar al menos un diagnóstico.',
            'diagnoses.array' => 'Los diagnósticos deben enviarse como un arreglo.',
            'diagnoses.min' => 'Debe registrar al menos un diagnóstico.',
            'diagnoses.max' => 'No se permiten más de 10 diagnósticos por consulta.',
            'diagnoses.*.cie10_code.required' => 'El código CIE-10 es obligatorio.',
            'diagnoses.*.cie10_code.exists' => 'El código CIE-10 no existe en el catálogo.',
            'diagnoses.*.diagnosis_type.required' => 'El tipo de diagnóstico es obligatorio.',
            'diagnoses.*.diagnosis_type.in' => 'El tipo de diagnóstico no es válido.',
            'ant_hta.required' => 'Debe indicar si el paciente tiene hipertensión arterial.',
            'ant_dm.required' => 'Debe indicar si el paciente tiene diabetes mellitus.',
            'ant_chronic.*.in' => 'Uno de los antecedentes crónicos no es válido.',
            'ant_chronic_other.max' => 'El detalle de otro antecedente no debe superar los 300 caracteres.',
            'ant_family.array' => 'Los antecedentes familiares deben enviarse como un arreglo.',
            'ant_family.*.in' => 'Uno de los antecedentes familiares no es válido.',
            'ant_family_other.max' => 'El detalle de otros antecedentes familiares no debe superar los 300 caracteres.',
            'ros.array' => 'La revisión por sistemas debe enviarse como un arreglo.',
            'ros.*.in' => 'Uno de los sistemas revisados no es válido.',
            'ros_notes.max' => 'Los hallazgos de la revisión por sistemas no deben superar los 2000 caracteres.',
            'prescriptions.array' => 'Las recetas deben enviarse como un arreglo.',
            'prescriptions.max' => 'No se permiten más de 20 recetas por consulta.',
            'prescriptions.*.generic_name.required_with' => 'El nombre genérico del medicamento es obligatorio.',
            'prescriptions.*.concentration.required_with' => 'La concentración del medicamento es obligatoria.',
            'prescriptions.*.form.required_with' => 'La forma farmacéutica es obligatoria.',
            'prescriptions.*.quantity.required_with' => 'La cantidad prescrita es obligatoria.',
            'prescriptions.*.quantity.integer' => 'La cantidad prescrita debe ser un número entero.',
            'prescriptions.*.quantity.min' => 'La cantidad prescrita debe ser mayor que cero.',
            'prescriptions.*.indications.required_with' => 'Las indicaciones de la receta son obligatorias.',
        ];
    }
}
