@php($brand = $page['props']['brand'] ?? null)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <link rel="icon" href="{{ $brand['logoUrl'] ?? '/favicon.svg' }}">

        {{-- Applied before the bundle loads so the brand color never flashes. --}}
        <style>
            :root {
                --brand: {{ $brand['primaryColor'] ?? '#4f46e5' }};
                --brand-foreground: {{ $brand['foregroundColor'] ?? '#ffffff' }};
            }
        </style>

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ $brand['name'] ?? config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
