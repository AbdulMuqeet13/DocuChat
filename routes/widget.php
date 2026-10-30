<?php

use App\Http\Controllers\Widget\WidgetConfigController;
use App\Http\Controllers\Widget\WidgetConversationController;
use App\Http\Controllers\Widget\WidgetFeedbackController;
use App\Http\Controllers\Widget\WidgetMessageController;
use App\Http\Controllers\Widget\WidgetScriptController;
use App\Http\Controllers\Widget\WidgetStreamController;
use App\Http\Middleware\ResolveWidgetWorkspace;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Widget API
|--------------------------------------------------------------------------
|
| Stateless, cookie-less endpoints called from customers' websites. Each
| request names a workspace by its public key and is checked against that
| workspace's allowed domains.
|
*/

Route::get('widget.js', WidgetScriptController::class)->name('widget.script');

Route::prefix('widget/v1/{publicKey}')
    ->middleware(ResolveWidgetWorkspace::class)
    ->name('widget.')
    ->group(function () {
        Route::get('config', [WidgetConfigController::class, 'show'])->name('config');
        Route::post('messages', [WidgetMessageController::class, 'store'])->middleware('throttle:widget')->name('messages.store');
        Route::get('messages/{message}/stream', [WidgetStreamController::class, 'show'])->name('messages.stream');
        Route::put('messages/{message}/feedback', [WidgetFeedbackController::class, 'update'])->name('messages.feedback');
        Route::get('conversations/{conversation}', [WidgetConversationController::class, 'show'])->whereNumber('conversation')->name('conversations.show');
    });
