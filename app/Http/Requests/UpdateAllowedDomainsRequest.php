<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAllowedDomainsRequest extends FormRequest
{
    /**
     * A hostname, optionally starting with "*." for all subdomains.
     */
    private const string DOMAIN_PATTERN = '/^(\*\.)?([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'domains' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $domains = $this->domains();

                if (count($domains) > config('widget.max_allowed_domains')) {
                    $validator->errors()->add('domains', 'Add up to '.config('widget.max_allowed_domains').' domains.');

                    return;
                }

                foreach ($domains as $domain) {
                    if (preg_match(self::DOMAIN_PATTERN, $domain) !== 1) {
                        $validator->errors()->add('domains', "“{$domain}” is not a valid domain. Use a format like example.com or *.example.com.");

                        return;
                    }
                }
            },
        ];
    }

    /**
     * One domain per line (or comma separated); pasted URLs are reduced to their host.
     *
     * @return list<string>
     */
    public function domains(): array
    {
        $entries = preg_split('/[\s,]+/', strtolower((string) $this->input('domains', ''))) ?: [];

        $domains = array_map(function (string $entry): string {
            $entry = trim($entry);

            if (str_contains($entry, '://')) {
                $entry = (string) parse_url($entry, PHP_URL_HOST);
            }

            return rtrim(explode('/', $entry)[0], '.');
        }, $entries);

        return array_values(array_unique(array_filter($domains, fn (string $domain): bool => $domain !== '')));
    }
}
