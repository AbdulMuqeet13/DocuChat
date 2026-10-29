<?php

namespace App\Http\Requests;

use App\Models\Document;
use App\Models\Workspace;
use App\Services\Documents\DocumentProcessingException;
use App\Services\Documents\Web\SafeUrlFetcher;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class ImportWebPageRequest extends FormRequest
{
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
            'url' => ['required', 'string', 'max:2000', 'url:http,https'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.url' => 'Enter a full web address starting with http:// or https://.',
        ];
    }

    /**
     * Reject private or internal addresses up front so the user gets instant feedback.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('url')) {
                    return;
                }

                try {
                    app(SafeUrlFetcher::class)->assertAllowed($this->string('url')->toString());
                } catch (DocumentProcessingException $exception) {
                    $validator->errors()->add('url', $exception->userMessage());
                }
            },
        ];
    }
}
