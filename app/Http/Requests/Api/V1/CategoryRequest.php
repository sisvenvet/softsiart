<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Category;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class CategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category instanceof Category
            ? $this->user()->can('update', $category)
            : $this->user()->can('create', Category::class);
    }

    /**
     * The pattern finds letters from any alphabet other than Latin, such as Cyrillic.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255', 'not_regex:/[^\P{L}\p{Latin}]/u', $this->uniqueSlug(...)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.not_regex' => 'Use only Latin letters in the category name, such as Design.',
        ];
    }

    /**
     * Different names can produce the same slug, so uniqueness is checked on the slug.
     */
    private function uniqueSlug(string $attribute, string $value, Closure $fail): void
    {
        $slug = Str::slug($value);

        if ($slug === '') {
            $fail('The category name must contain letters or numbers.');

            return;
        }

        $isTaken = Category::where('slug', $slug)
            ->whereKeyNot($this->route('category')?->id)
            ->exists();

        if ($isTaken) {
            $fail('A category with this name already exists.');
        }
    }

    /**
     * @return array{name: string, slug: string}
     */
    public function categoryAttributes(): array
    {
        $name = $this->validated('name');

        return ['name' => $name, 'slug' => Str::slug($name)];
    }
}
