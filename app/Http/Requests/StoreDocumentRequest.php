<?php

namespace App\Http\Requests;

use App\Models\Document;
use App\Models\Workspace;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\File;

class StoreDocumentRequest extends FormRequest
{
    public const array EXTENSIONS = ['pdf', 'docx', 'txt', 'md'];

    public function authorize(): Response
    {
        /** @var Workspace $workspace */
        $workspace = $this->route('workspace');

        return Gate::inspect('create', [Document::class, $workspace]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                // Check both the detected content type and the name's extension: the extension
                // decides which extractor runs, so it must not be spoofable.
                File::types(self::EXTENSIONS)->extensions(self::EXTENSIONS)->max(self::maxFileSizeKb()),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.mimes' => 'Upload a PDF, Word (.docx), text (.txt) or Markdown (.md) file.',
            'file.extensions' => 'Upload a PDF, Word (.docx), text (.txt) or Markdown (.md) file.',
            'file.max' => 'Files can be up to '.round(self::maxFileSizeKb() / 1024, 1).' MB.',
        ];
    }

    public static function maxFileSizeKb(): int
    {
        return config('demo.enabled')
            ? (int) config('demo.limits.max_file_size_kb')
            : (int) config('documents.max_file_size_kb');
    }
}
