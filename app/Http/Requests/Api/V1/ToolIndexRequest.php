<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ToolType;
use App\Enums\UserRole;
use App\Models\Tool;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ToolIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Tool::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(ToolType::class)],
            'category' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:255'],
            'tag' => ['nullable', 'string', 'max:50'],
            'recommended_for' => ['nullable', Rule::enum(UserRole::class)],
            'sort' => ['nullable', Rule::in(['newest', 'name', 'recommended', 'rating'])],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ];
    }
}
