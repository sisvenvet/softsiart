<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TwoFactorMethod;
use App\Services\TwoFactorSetup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BeginTwoFactorRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(TwoFactorSetup $twoFactorSetup): array
    {
        return [
            'method' => ['required', Rule::enum(TwoFactorMethod::class)->only($twoFactorSetup->availableMethods())],
            'password' => ['required', 'current_password'],
        ];
    }
}
