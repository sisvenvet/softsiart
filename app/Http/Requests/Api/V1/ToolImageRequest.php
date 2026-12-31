<?php

namespace App\Http\Requests\Api\V1;

use App\Models\ToolImage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

class ToolImageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('tool'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', File::types(['jpg', 'png', 'webp', 'gif'])->max(5 * 1024)],
        ];
    }

    /**
     * Images are chosen together but uploaded one by one, so the message says which one failed.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $file = $this->file('image');
        $name = $file instanceof UploadedFile ? $file->getClientOriginalName() : 'The file';

        return [
            'image.mimes' => "{$name} is damaged or isn't a JPG, PNG, WebP or GIF image.",
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->route('tool')->images()->count() >= ToolImage::MAX_PER_TOOL) {
                    $validator->errors()->add('image', 'A tool can have at most '.ToolImage::MAX_PER_TOOL.' images.');
                }
            },
        ];
    }
}
