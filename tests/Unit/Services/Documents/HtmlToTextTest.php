<?php

use App\Services\Documents\Extraction\HtmlToText;

it('keeps main content and drops navigation, scripts and footers', function () {
    $html = <<<'HTML'
        <html><head><title>Bluepeak Clinic | Visiting hours</title><style>.x{}</style></head>
        <body>
          <nav><a href="/">Home</a><a href="/about">About</a></nav>
          <main>
            <h1>Visiting hours</h1>
            <p>Visitors are welcome from <strong>9am</strong> to 8pm.</p>
            <ul><li>Two visitors per patient</li><li>Children under 12 with an adult</li></ul>
          </main>
          <script>trackVisitor();</script>
          <footer>© Bluepeak</footer>
        </body></html>
        HTML;

    $extracted = (new HtmlToText)->convert($html);
    $text = $extracted->pages[0]->text;

    expect($extracted->title)->toBe('Bluepeak Clinic | Visiting hours')
        ->and($text)->toContain('Visitors are welcome from 9am to 8pm.')
        ->and($text)->toContain('- Two visitors per patient')
        ->and($text)->not->toContain('trackVisitor')
        ->and($text)->not->toContain('About')
        ->and($text)->not->toContain('© Bluepeak');
});

it('prefers the Open Graph title', function () {
    $extracted = (new HtmlToText)->convert('<html><head><meta property="og:title" content="Fee Guide"><title>Home</title></head><body><p>Text</p></body></html>');

    expect($extracted->title)->toBe('Fee Guide');
});
