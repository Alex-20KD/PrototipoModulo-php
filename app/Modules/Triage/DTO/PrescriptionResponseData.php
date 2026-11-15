<?php

namespace App\Modules\Triage\DTO;

use App\Modules\Triage\Models\Prescription;
use JsonSerializable;

final readonly class PrescriptionResponseData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public string $genericName,
        public string $concentration,
        public string $form,
        public int $quantity,
        public string $indications,
    ) {}

    public static function fromModel(Prescription $prescription): self
    {
        return new self(
            id: (int) $prescription->id,
            genericName: (string) $prescription->generic_name,
            concentration: (string) $prescription->concentration,
            form: (string) $prescription->form,
            quantity: (int) $prescription->quantity,
            indications: (string) $prescription->indications,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'generic_name' => $this->genericName,
            'concentration' => $this->concentration,
            'form' => $this->form,
            'quantity' => $this->quantity,
            'indications' => $this->indications,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
