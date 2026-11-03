<?php

use App\Http\Controllers\AiUsageController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatMessageController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoSessionController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentRetryController;
use App\Http\Controllers\InsightsController;
use App\Http\Controllers\InsightsConversationController;
use App\Http\Controllers\MessageFeedbackController;
use App\Http\Controllers\MessageStreamController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StarterQuestionController;
use App\Http\Controllers\TopicLabelingController;
use App\Http\Controllers\UnansweredQuestionController;
use App\Http\Controllers\WebPageImportController;
use App\Http\Controllers\WidgetPreviewController;
use App\Http\Controllers\WidgetSettingsController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\RememberCurrentWorkspace;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::post('demo', [DemoSessionController::class, 'store'])
    ->middleware(['guest', 'throttle:demo-session'])
    ->name('demo.store');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('workspaces', WorkspaceController::class);

    Route::scopeBindings()->middleware(RememberCurrentWorkspace::class)->prefix('workspaces/{workspace}')->name('workspaces.')->group(function () {
        Route::resource('documents', DocumentController::class)->only(['index', 'show', 'destroy']);
        Route::post('documents', [DocumentController::class, 'store'])->middleware('throttle:documents')->name('documents.store');
        Route::post('documents/web-pages', [WebPageImportController::class, 'store'])->middleware('throttle:documents')->name('documents.web-pages.store');
        Route::post('documents/{document}/retry', [DocumentRetryController::class, 'store'])->middleware('throttle:documents')->name('documents.retry');

        Route::get('chat', [ChatController::class, 'index'])->name('chat.index');
        Route::get('chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');
        Route::delete('chat/{conversation}', [ConversationController::class, 'destroy'])->name('chat.destroy');
        Route::post('chat-messages', [ChatMessageController::class, 'store'])->middleware('throttle:chat')->name('chat.messages.store');
        Route::get('messages/{message}/stream', [MessageStreamController::class, 'show'])->name('messages.stream');
        Route::put('messages/{message}/feedback', [MessageFeedbackController::class, 'update'])->name('messages.feedback');

        Route::put('starter-questions', [StarterQuestionController::class, 'update'])->name('starter-questions.update');

        Route::get('widget', [WidgetSettingsController::class, 'edit'])->name('widget.edit');
        Route::put('widget', [WidgetSettingsController::class, 'update'])->name('widget.update');
        Route::get('widget/preview', WidgetPreviewController::class)->name('widget.preview');

        Route::get('insights', [InsightsController::class, 'show'])->name('insights.show');
        Route::get('insights/conversations', [InsightsConversationController::class, 'index'])->name('insights.conversations.index');
        Route::get('insights/conversations/{conversation}', [InsightsConversationController::class, 'show'])->name('insights.conversations.show');
        Route::get('insights/unanswered', [UnansweredQuestionController::class, 'index'])->name('insights.unanswered');
        Route::post('insights/topics', [TopicLabelingController::class, 'store'])->name('insights.topics.store');
    });

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');

    Route::get('settings/branding', [BrandingController::class, 'edit'])->name('branding.edit');
    Route::post('settings/branding', [BrandingController::class, 'update'])->name('branding.update');
    Route::get('admin/ai-usage', [AiUsageController::class, 'show'])->name('admin.ai-usage');

    Route::delete('settings/branding/preview', [BrandingController::class, 'destroy'])->name('branding.preview.destroy');
});
