<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ToolType;
use App\Models\Category;
use App\Models\Tool;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ToolRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $tool = $this->route('tool');

        return $tool instanceof Tool
            ? $this->user()->can('update', $tool)
            : $this->user()->can('create', Tool::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [...$presence, 'string', 'max:255'],
            'type' => [...$presence, Rule::enum(ToolType::class)],
            'url' => [
                ...$presence,
                'string',
                'max:255',
                'url:http,https',
                Rule::unique(Tool::class)->ignore($this->route('tool')),
            ],
            'description' => [...$presence, 'string', 'max:5000'],
            'how_to_use' => ['nullable', 'string', 'max:10000'],
            'category_ids' => [...$presence, 'array', 'min:1', 'max:5'],
            'category_ids.*' => ['integer', 'distinct', Rule::exists(Category::class, 'id')],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.unique' => 'This tool has already been shared.',
            'category_ids.required' => 'Choose at least one category.',
            'category_ids.max' => 'Choose at most :max categories.',
        ];
    }
}
