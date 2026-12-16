<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>MSP - Formulario 002</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #000; padding: 15px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        td, th { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
        .header-title { text-align: center; font-weight: bold; font-size: 13px; background: #e0e0e0; padding: 6px; }
        .section-title { font-weight: bold; font-size: 11px; background: #f0f0f0; padding: 4px 6px; }
        .no-border { border: none; }
        .label { font-weight: bold; font-size: 10px; color: #333; }
        .value { font-size: 11px; min-height: 18px; }
        .footer { text-align: center; font-size: 9px; margin-top: 15px; color: #555; border-top: 1px solid #999; padding-top: 6px; }
        .empty-row td { height: 50px; }
        .empty-row-sm td { height: 30px; }
        .checkbox { display: inline-block; width: 11px; height: 11px; border: 1px solid #000; margin-right: 3px; vertical-align: middle; text-align: center; font-size: 9px; font-weight: bold; line-height: 10px; }
        .signature-line { border-top: 1px solid #000; width: 200px; margin: 30px auto 5px; }
        .signature-label { text-align: center; font-size: 10px; color: #333; }
    </style>
</head>
<body>
    @php
        $user = $appointment->user;
        $doctor = $appointment->doctor;
        $vs = $appointment->vitalSigns;

        $antFamily = is_array($appointment->ant_family) ? $appointment->ant_family : [];
        $ros = is_array($appointment->ros) ? $appointment->ros : [];
        $familyOther = trim((string) $appointment->ant_family_other);
        $rosNotes = trim((string) $appointment->ros_notes);

        $mark = static function (bool $checked): string {
            return $checked
                ? '<span class="checkbox">X</span>'
                : '<span class="checkbox"></span>';
        };
    @endphp

    {{-- HEADER --}}
    <table>
        <tr>
            <td colspan="6" class="header-title">
                MINISTERIO DE SALUD PÚBLICA — FORMULARIO 002<br>
                CONSULTA EXTERNA — ANAMNESIS Y EXAMEN FÍSICO
            </td>
        </tr>
        <tr>
            <td class="label" style="width:20%;">ESTABLECIMIENTO</td>
            <td class="label" style="width:20%;">NOMBRE</td>
            <td class="label" style="width:15%;">APELLIDO</td>
            <td class="label" style="width:10%;">SEXO</td>
            <td class="label" style="width:10%;">EDAD</td>
            <td class="label" style="width:25%;">N° HISTORIA CLÍNICA</td>
        </tr>
        <tr>
            <td class="value">Centro de Salud</td>
            <td class="value">{{ explode(' ', $user->nombres)[0] ?? '' }}</td>
            <td class="value">{{ implode(' ', array_slice(explode(' ', $user->nombres), 1)) }}</td>
            <td class="value">{{ $user->sexo }}</td>
            <td class="value">{{ $user->edad }}</td>
            <td class="value">HC-{{ str_pad($user->id, 6, '0', STR_PAD_LEFT) }}</td>
        </tr>
    </table>

    {{-- 1. MOTIVO DE CONSULTA --}}
    <table>
        <tr>
            <td class="section-title">1. MOTIVO DE CONSULTA</td>
        </tr>
        <tr>
            <td class="value" style="min-height:40px; padding:8px;">
                {{ $vs ? $vs->reason_for_consultation : '' }}
            </td>
        </tr>
    </table>

    {{-- 2. ANTECEDENTES PERSONALES --}}
    <table>
        <tr>
            <td colspan="4" class="section-title">2. ANTECEDENTES PERSONALES</td>
        </tr>
        <tr>
            <td class="label" style="width:25%;">HTA</td>
            <td style="width:25%;">
                @if($appointment->ant_hta)
                    {!! $mark(true) !!} Sí — {{ $appointment->ant_hta_years ?? '?' }} año(s)<br>
                    Tratamiento: {{ $appointment->ant_hta_treatment ? 'Sí — '.($appointment->ant_hta_medication ?? 'N/E') : 'No' }}
                @else
                    {!! $mark(true) !!} Niega
                @endif
            </td>
            <td class="label" style="width:25%;">Diabetes</td>
            <td style="width:25%;">
                @if($appointment->ant_dm)
                    {!! $mark(true) !!} Sí — {{ $appointment->ant_dm_years ?? '?' }} año(s)<br>
                    Tratamiento: {{ $appointment->ant_dm_treatment ? 'Sí — '.($appointment->ant_dm_medication ?? 'N/E') : 'No' }}
                @else
                    {!! $mark(true) !!} Niega
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">Enf. Crónicas</td>
            <td colspan="3">
                @if(!empty($appointment->ant_chronic))
                    {!! $mark(true) !!} {{ implode(', ', array_map('ucfirst', $appointment->ant_chronic)) }}
                    @if($appointment->ant_chronic_other)
                        — Otra: {{ $appointment->ant_chronic_other }}
                    @endif
                @else
                    {!! $mark(true) !!} Niega
                @endif
            </td>
        </tr>
        <tr class="empty-row-sm">
            <td class="label">Observaciones</td>
            <td colspan="3">{{ $appointment->ant_observations ?? '' }}</td>
        </tr>
    </table>

    {{-- 3. ANTECEDENTES FAMILIARES --}}
    <table>
        <tr>
            <td colspan="4" class="section-title">3. ANTECEDENTES FAMILIARES</td>
        </tr>
        @if(empty($antFamily) && $familyOther === '')
            <tr>
                <td colspan="4" class="value">No registrado en esta consulta</td>
            </tr>
        @else
            @php
                $familyRows = [
                    ['cardiopatias', 'Cardiopatías', 'diabetes', 'Diabetes'],
                    ['hta', 'HTA', 'cancer', 'Cáncer'],
                    ['tuberculosis', 'Tuberculosis', 'mentales', 'Enf. Mentales'],
                ];
            @endphp
            @foreach($familyRows as [$keyLeft, $labelLeft, $keyRight, $labelRight])
                @php
                    $left = $antFamily[$keyLeft] ?? null;
                    $right = $antFamily[$keyRight] ?? null;
                @endphp
                <tr>
                    <td class="label" style="width:25%;">{{ $labelLeft }}</td>
                    <td style="width:25%;">
                        {!! $mark($left === 'si') !!} Sí
                        {!! $mark($left === 'no') !!} No
                    </td>
                    <td class="label" style="width:25%;">{{ $labelRight }}</td>
                    <td style="width:25%;">
                        {!! $mark($right === 'si') !!} Sí
                        {!! $mark($right === 'no') !!} No
                    </td>
                </tr>
            @endforeach
            <tr class="empty-row-sm">
                <td class="label">Otros</td>
                <td colspan="3">{{ $familyOther }}</td>
            </tr>
        @endif
    </table>

    {{-- 4. ENFERMEDAD O PROBLEMA ACTUAL --}}
    <table>
        <tr>
            <td class="section-title">4. ENFERMEDAD O PROBLEMA ACTUAL</td>
        </tr>
        <tr>
            <td class="value" style="padding:8px;">
                <span class="label">Cronología y descripción:</span><br>
                {{ $appointment->anamnesis ?? '' }}
            </td>
        </tr>
        <tr class="empty-row-sm">
            <td></td>
        </tr>
    </table>

    {{-- 5. EXAMEN FÍSICO REGIONAL --}}
    <table>
        <tr>
            <td class="section-title">5. EXAMEN FÍSICO REGIONAL</td>
        </tr>
        <tr>
            <td class="value" style="min-height:50px; padding:8px;">
                {{ $appointment->physical_exam ?? 'No registrado' }}
            </td>
        </tr>
    </table>

    {{-- 6. REVISIÓN ACTUAL DE ÓRGANOS Y SISTEMAS --}}
    <table>
        <tr>
            <td colspan="6" class="section-title">6. REVISIÓN ACTUAL DE ÓRGANOS Y SISTEMAS</td>
        </tr>
        @if(empty($ros) && $rosNotes === '')
            <tr>
                <td colspan="6" class="value">No registrado en esta consulta</td>
            </tr>
        @else
            @php
                $rosRows = [
                    ['sentidos', 'Órganos de los Sentidos', 'respiratorio', 'Respiratorio', 'cardiovascular', 'Cardiovascular'],
                    ['digestivo', 'Digestivo', 'genitourinario', 'Genito Urinario', 'musculoesqueletico', 'Músculo Esquelético'],
                    ['endocrino', 'Endocrino', 'hemolinfatico', 'Hemo Linfático', 'nervioso', 'Nervioso'],
                ];
            @endphp
            @foreach($rosRows as [$keyA, $labelA, $keyB, $labelB, $keyC, $labelC])
                @php
                    $stateA = $ros[$keyA] ?? null;
                    $stateB = $ros[$keyB] ?? null;
                    $stateC = $ros[$keyC] ?? null;
                @endphp
                <tr>
                    <td class="label" style="width:16%;">{{ $labelA }}</td>
                    <td style="width:17%;">
                        {!! $mark($stateA === 'sin_patologia') !!} Sin patología
                        @if($stateA === 'alterado')<br><span style="font-weight:bold;">Con hallazgo</span>@endif
                    </td>
                    <td class="label" style="width:16%;">{{ $labelB }}</td>
                    <td style="width:17%;">
                        {!! $mark($stateB === 'sin_patologia') !!} Sin patología
                        @if($stateB === 'alterado')<br><span style="font-weight:bold;">Con hallazgo</span>@endif
                    </td>
                    <td class="label" style="width:16%;">{{ $labelC }}</td>
                    <td style="width:18%;">
                        {!! $mark($stateC === 'sin_patologia') !!} Sin patología
                        @if($stateC === 'alterado')<br><span style="font-weight:bold;">Con hallazgo</span>@endif
                    </td>
                </tr>
            @endforeach
            @if($rosNotes !== '')
                <tr>
                    <td class="label">Hallazgos</td>
                    <td colspan="5">{{ $rosNotes }}</td>
                </tr>
            @endif
        @endif
    </table>

    {{-- 7. SIGNOS VITALES Y ANTROPOMETRIA --}}
    <table>
        <tr>
            <td colspan="7" class="section-title">7. SIGNOS VITALES Y ANTROPOMETRÍA</td>
        </tr>
        <tr>
            <td class="label">FECHA DE MEDICIÓN</td>
            <td class="label">TEMPERATURA °C</td>
            <td class="label">PRESIÓN ARTERIAL</td>
            <td class="label">PULSO/min</td>
            <td class="label">FREC. RESPIRATORIA</td>
            <td class="label">PESO/Kg</td>
            <td class="label">TALLA/cm</td>
        </tr>
        <tr>
            <td class="value">{{ $vs ? $vs->created_at->format('d/m/Y H:i') : '' }}</td>
            <td class="value">{{ $vs ? $vs->temperature : '' }}</td>
            <td class="value">{{ $vs ? $vs->blood_pressure : '' }}</td>
            <td class="value">{{ $vs ? $vs->heart_rate : '' }}</td>
            <td class="value">{{ $vs ? $vs->respiratory_rate : '' }}</td>
            <td class="value">{{ $vs ? $vs->weight_kg : '' }}</td>
            <td class="value">{{ $vs ? $vs->height_cm : '' }}</td>
        </tr>
    </table>

    {{-- 8. DIAGNÓSTICO --}}
    <table>
        <tr>
            <td colspan="3" class="section-title">8. DIAGNÓSTICO</td>
        </tr>
        <tr>
            <td class="label" style="width:20%;">CÓDIGO CIE-10</td>
            <td class="label" style="width:50%;">DESCRIPCIÓN</td>
            <td class="label" style="width:30%;">TIPO</td>
        </tr>
        @forelse($appointment->diagnoses as $i => $diag)
            <tr>
                <td class="value" style="font-weight:bold;">{{ $i === 0 ? 'PRINCIPAL: ' : 'ASOCIADO: ' }}{{ $diag->cie10_code }}</td>
                <td class="value">{{ $diag->cie10_description }}</td>
                <td class="value" style="text-transform:uppercase;">{{ \App\Modules\Triage\Models\Appointment::DIAGNOSIS_TYPES[$diag->diagnosis_type] ?? '' }}</td>
            </tr>
        @empty
            @if($appointment->cie10_code)
                <tr>
                    <td class="value" style="font-weight:bold;">PRINCIPAL: {{ $appointment->cie10_code }}</td>
                    <td class="value">{{ $appointment->cie10_description }}</td>
                    <td class="value" style="text-transform:uppercase;">{{ \App\Modules\Triage\Models\Appointment::DIAGNOSIS_TYPES[$appointment->diagnosis_type] ?? '' }}</td>
                </tr>
            @else
                <tr><td colspan="3" class="value">No registrado</td></tr>
            @endif
        @endforelse
    </table>

    {{-- 9. PLAN DE TRATAMIENTO / RECETA --}}
    @if($appointment->prescriptions && $appointment->prescriptions->count() > 0)
    <table>
        <tr>
            <td colspan="5" class="section-title">9. PLAN DE TRATAMIENTO / RECETA</td>
        </tr>
        <tr>
            <td class="label" style="width:25%;">MEDICAMENTO</td>
            <td class="label" style="width:15%;">CONCENTRACIÓN</td>
            <td class="label" style="width:15%;">FORMA FARM.</td>
            <td class="label" style="width:10%;">CANTIDAD</td>
            <td class="label" style="width:35%;">INDICACIONES</td>
        </tr>
        @foreach($appointment->prescriptions as $rx)
        <tr>
            <td class="value">{{ $rx->generic_name }}</td>
            <td class="value">{{ $rx->concentration }}</td>
            <td class="value">{{ $rx->form }}</td>
            <td class="value" style="text-align:center;">{{ $rx->quantity }}</td>
            <td class="value">{{ $rx->indications }}</td>
        </tr>
        @endforeach
    </table>
    @endif

    {{-- Doctor info --}}
    <table>
        <tr>
            <td class="label" style="width:30%;">MÉDICO RESPONSABLE</td>
            <td class="value">{{ $doctor->nombres }} — {{ $doctor->especialidad }}</td>
        </tr>
        <tr>
            <td class="label">FECHA DE CITA</td>
            <td class="value">{{ $appointment->appointment_date->format('d/m/Y H:i') }}</td>
        </tr>
    </table>

    {{-- Firma --}}
    <div style="margin-top: 30px;">
        <table>
            <tr>
                <td class="no-border" style="width:50%; text-align:center; padding-top:40px;">
                    <div class="signature-line"></div>
                    <div class="signature-label">FIRMA DEL PROFESIONAL</div>
                </td>
                <td class="no-border" style="width:50%; text-align:center; padding-top:40px;">
                    <div class="signature-line"></div>
                    <div class="signature-label">FIRMA DEL PACIENTE / REPRESENTANTE</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        SNS-MSP / HCU-form.002 / 2008 &nbsp;&nbsp; CONSULTA EXTERNA - ANAMNESIS Y EXAMEN FISICO
    </div>
</body>
</html>
