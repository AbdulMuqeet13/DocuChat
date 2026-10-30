<?php

namespace App\Http\Controllers\Widget;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

/**
 * Serves the embeddable widget at a stable URL (/widget.js) regardless of the
 * hashed file name Vite gives the build.
 */
class WidgetScriptController extends Controller
{
    private const string ENTRY = 'resources/js/widget/main.ts';

    public function __invoke(): Response
    {
        $hotFile = public_path('hot');

        // During `npm run dev`, load the widget module straight from the Vite dev server.
        if (File::exists($hotFile)) {
            $devServer = rtrim(trim(File::get($hotFile)), '/');
            $loader = sprintf(
                '(function(){var s=document.currentScript;window.__docuchatBoot={key:s&&s.dataset.key,base:%s};import(%s);})();',
                json_encode(rtrim((string) config('app.url'), '/')),
                json_encode($devServer.'/'.self::ENTRY),
            );

            return $this->javascript($loader, 'no-store');
        }

        $manifestPath = public_path('build/manifest.json');
        $manifest = File::exists($manifestPath) ? json_decode(File::get($manifestPath), true) : null;
        $file = is_array($manifest) ? ($manifest[self::ENTRY]['file'] ?? null) : null;

        if (! is_string($file) || ! File::exists(public_path("build/{$file}"))) {
            return $this->javascript('console.error("DocuChat widget is not built. Run `npm run build`.");', 'no-store', 404);
        }

        // Vite emits top-level declarations; the wrapper keeps them out of the host page's globals.
        $code = '(function(){'.File::get(public_path("build/{$file}"))."\n})();";

        return $this->javascript($code, 'public, max-age=3600');
    }

    private function javascript(string $code, string $cacheControl, int $status = 200): Response
    {
        return response($code, $status, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => $cacheControl,
            'Access-Control-Allow-Origin' => '*',
        ]);
    }
}
