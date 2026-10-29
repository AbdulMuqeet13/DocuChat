<?php

use App\Services\Documents\Extraction\TextCleaner;

it('normalizes whitespace, line endings and blank lines', function () {
    $text = "  Hello\u{00A0}  world \r\n\r\n\r\n\r\nNext\tline  \n";

    expect((new TextCleaner)->clean($text))->toBe("Hello world\n\nNext line");
});

it('re-joins words hyphenated across line breaks', function () {
    expect((new TextCleaner)->clean("Please read the infor-\nmation carefully."))->toBe('Please read the information carefully.');
});

it('removes control characters and soft hyphens', function () {
    expect((new TextCleaner)->clean("Fee\u{0007} sched\u{00AD}ule"))->toBe('Fee schedule');
});

it('converts Windows-1252 text to UTF-8', function () {
    $latin = mb_convert_encoding('Café prices', 'Windows-1252', 'UTF-8');

    expect((new TextCleaner)->clean($latin))->toBe('Café prices');
});
