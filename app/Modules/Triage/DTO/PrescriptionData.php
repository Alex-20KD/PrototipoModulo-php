<?php

namespace App\Modules\Triage\DTO;

final readonly class PrescriptionData
{
    public function __construct(
        public string $genericName,
        public string $concentration,
        public string $form,
        public int $quantity,
        public string $indications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            genericName: (string) $data['generic_name'],
            concentration: (string) $data['concentration'],
            form: (string) $data['form'],
            quantity: (int) $data['quantity'],
            indications: (string) $data['indications'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'generic_name' => $this->genericName,
            'concentration' => $this->concentration,
            'form' => $this->form,
            'quantity' => $this->quantity,
            'indications' => $this->indications,
        ];
    }
}
