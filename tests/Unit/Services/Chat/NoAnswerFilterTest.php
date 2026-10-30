<?php

use App\Services\Chat\NoAnswerFilter;

it('streams normal answers as soon as they cannot be the marker', function () {
    $filter = new NoAnswerFilter;

    expect($filter->push('Our'))->toBe('Our')
        ->and($filter->push(' fees'))->toBe(' fees')
        ->and($filter->flush())->toBe('')
        ->and($filter->isUnanswered())->toBeFalse();
});

it('detects the marker even when it arrives in pieces and hides it', function () {
    $filter = new NoAnswerFilter;

    $shown = $filter->push('[[NO_')
        .$filter->push('ANS')
        .$filter->push("WER]]\nSorry, I don't have")
        .$filter->push(' that information.')
        .$filter->flush();

    expect($shown)->toBe("Sorry, I don't have that information.")
        ->and($filter->isUnanswered())->toBeTrue();
});

it('releases held back text that only looked like the marker', function () {
    $filter = new NoAnswerFilter;

    expect($filter->push('[['))->toBe('')
        ->and($filter->push('note]] here'))->toBe('[[note]] here')
        ->and($filter->isUnanswered())->toBeFalse();
});

it('strips the marker from complete text', function () {
    expect(NoAnswerFilter::strip("  [[NO_ANSWER]]\nPlease call us."))->toBe('Please call us.');
});
