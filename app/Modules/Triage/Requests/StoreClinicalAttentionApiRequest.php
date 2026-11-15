<?php

namespace App\Modules\Triage\Requests;

use App\Modules\Triage\Support\ClinicalAttentionRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreClinicalAttentionApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ClinicalAttentionRules::rules();
    }

    public function messages(): array
    {
        return ClinicalAttentionRules::messages();
    }
}
