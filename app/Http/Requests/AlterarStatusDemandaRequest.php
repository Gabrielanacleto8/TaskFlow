<?php

namespace App\Http\Requests;

use App\Enums\StatusDemanda;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlterarStatusDemandaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(StatusDemanda::class)],
        ];
    }

    public function novoStatus(): StatusDemanda
    {
        return StatusDemanda::from($this->validated('status'));
    }
}
