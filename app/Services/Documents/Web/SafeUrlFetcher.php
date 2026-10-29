<?php

namespace App\Services\Documents\Web;

use App\Services\Documents\DocumentProcessingException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Psr\Http\Message\UriInterface;

/**
 * Fetches public web pages for import while preventing server-side request forgery:
 * only http(s), only public IP addresses (checked again on every redirect, with the
 * connection pinned to the checked IP), limited size, time and content types.
 */
class SafeUrlFetcher
{
    private const int MAX_REDIRECTS = 3;

    private const array ALLOWED_CONTENT_TYPES = ['text/html', 'application/xhtml+xml', 'text/plain'];

    public function __construct(private HostResolver $resolver) {}

    /**
     * Throws if the URL may not be fetched; used both when importing and when processing.
     *
     * @return array{host: string, port: int, ip: string}
     *
     * @throws DocumentProcessingException
     */
    public function assertAllowed(string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(trim($parts['host'] ?? '', '[]'));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new DocumentProcessingException('Enter a full web address starting with http:// or https://.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new DocumentProcessingException('Web addresses with usernames or passwords are not supported.');
        }

        if ($host === 'localhost' || Str::endsWith($host, ['.localhost', '.local', '.internal'])) {
            throw new DocumentProcessingException('Only public websites can be imported.', "Blocked internal host {$host}");
        }

        $addresses = $this->resolver->resolve($host);

        if ($addresses === []) {
            throw new DocumentProcessingException('We could not find that website. Check the address and try again.');
        }

        foreach ($addresses as $address) {
            if (! $this->isPublicIp($address)) {
                throw new DocumentProcessingException('Only public websites can be imported.', "Blocked non-public address {$address} for {$host}");
            }
        }

        return ['host' => $host, 'port' => (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80)), 'ip' => $addresses[0]];
    }

    /**
     * @throws DocumentProcessingException
     */
    public function fetch(string $url): string
    {
        $target = $this->assertAllowed($url);
        $maxBytes = (int) config('documents.web_import.max_bytes');

        try {
            $response = Http::withHeaders(['User-Agent' => 'DocuChatBot/1.0 (+document import)', 'Accept' => 'text/html,text/plain'])
                ->timeout((int) config('documents.web_import.timeout_seconds'))
                ->connectTimeout(5)
                ->withOptions([
                    'stream' => true,
                    // Pin DNS to the address we validated, so a second lookup cannot point elsewhere.
                    'curl' => [CURLOPT_RESOLVE => ["{$target['host']}:{$target['port']}:{$target['ip']}"]],
                    'allow_redirects' => [
                        'max' => self::MAX_REDIRECTS,
                        'protocols' => ['http', 'https'],
                        'on_redirect' => function ($request, $response, UriInterface $uri): void {
                            $this->assertAllowed((string) $uri);
                        },
                    ],
                ])
                ->get($url);
        } catch (ConnectionException $exception) {
            throw new DocumentProcessingException('We could not reach that website. It may be down or blocking automated access.', $exception->getMessage(), $exception);
        }

        if ($response->failed()) {
            throw new DocumentProcessingException("The website responded with an error (HTTP {$response->status()}).");
        }

        $contentType = strtolower(trim(explode(';', $response->header('Content-Type'))[0]));

        if ($contentType !== '' && ! in_array($contentType, self::ALLOWED_CONTENT_TYPES, true)) {
            throw new DocumentProcessingException('That address is not a web page. Upload files like PDFs directly instead.');
        }

        $body = $response->toPsrResponse()->getBody();
        $html = '';

        while (! $body->eof()) {
            $html .= $body->read(65536);

            if (strlen($html) > $maxBytes) {
                throw new DocumentProcessingException('That web page is too large to import.');
            }
        }

        return $html;
    }

    private function isPublicIp(string $address): bool
    {
        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }
}
