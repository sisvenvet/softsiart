<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ToolDifficulty;
use App\Enums\ToolType;
use App\Models\Category;
use App\Models\Role;
use App\Models\Tool;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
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
     * Tags are compared by name, so "AI" and " ai " must become the same tag.
     */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('tags'))) {
            $this->merge(['tags' => collect($this->input('tags'))
                ->map(fn (mixed $tag): mixed => is_string($tag) ? Str::lower(Str::squish($tag)) : $tag)
                ->filter(fn (mixed $tag): bool => $tag !== null && $tag !== '')
                ->unique()
                ->values()
                ->all()]);
        }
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
            'documentation_url' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'documentation' => ['nullable', 'string', 'max:20000'],
            'examples' => ['nullable', 'string', 'max:10000'],
            'video_url' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'difficulty' => ['nullable', Rule::enum(ToolDifficulty::class)],
            'category_ids' => [...$presence, 'array', 'min:1', 'max:5'],
            'category_ids.*' => ['integer', 'distinct', Rule::exists(Category::class, 'id')],
            'role_ids' => ['sometimes', 'array'],
            'role_ids.*' => ['integer', 'distinct', Rule::exists(Role::class, 'id')],
            'tags' => ['sometimes', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50', 'not_regex:/,/'],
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
            'tags.max' => 'Add at most :max tags.',
            'tags.*.max' => 'Each tag can have at most :max characters.',
        ];
    }
}
