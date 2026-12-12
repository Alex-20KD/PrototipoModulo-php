<?php

namespace App\Modules\Triage\Controllers\Api;

use App\Modules\Triage\DTOs\VitalSignRequestDTO;
use App\Modules\Triage\DTOs\VitalSignResponseDTO;
use App\Modules\Triage\Models\VitalSign;
use App\Modules\Triage\Requests\StoreVitalSignApiRequest;
use App\Traits\ApiResponseTrait;
use Illuminate\Routing\Controller;

class NursingController extends Controller
{
    use ApiResponseTrait;

    public function store(StoreVitalSignApiRequest $request)
    {
        // Deserializa el JSON validado a un DTO tipado.
        $data = VitalSignRequestDTO::fromArray($request->validated());

        $vitalSign = VitalSign::create($data->toModelAttributes());

        // Serializa el modelo al contrato JSON de respuesta.
        return $this->created(
            'Signos vitales registrados con éxito',
            VitalSignResponseDTO::fromModel($vitalSign)->toArray()
        );
    }
}
