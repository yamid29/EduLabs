<?php

use App\Http\Controllers\Tickets\TicketController;
use App\Http\Controllers\Tickets\TicketAssistantController;
use App\Http\Controllers\Chat\AgentConversationController;
use App\Http\Controllers\Chat\ChatAgentLoginController;
use App\Http\Controllers\Chat\ConversationController;
use App\Http\Middleware\EnsureChatAgent;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('chat.index');
});

Route::middleware(EnsureChatAgent::class)->group(function () {
    Route::resource('tickets', TicketController::class);

    Route::post('tickets/assistant/suggestions', [TicketAssistantController::class, 'suggest'])
        ->name('tickets.assistant.suggestions');
    Route::get('tickets/{ticket}/assistant', [TicketAssistantController::class, 'analyze'])
        ->name('tickets.assistant.analyze');
    Route::post('tickets/{ticket}/assistant/questions', [TicketAssistantController::class, 'ask'])
        ->name('tickets.assistant.questions');
});

Route::prefix('chat')->name('chat.')->group(function () {
    Route::get('/', [ConversationController::class, 'index'])->name('index');
    Route::get('/new', [ConversationController::class, 'create'])->name('create');
    Route::post('/conversations', [ConversationController::class, 'store'])->name('conversations.store');
    Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
    Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'send'])->name('conversations.messages.store');
    Route::get('/conversations/{conversation}/messages', [ConversationController::class, 'updates'])->name('conversations.messages');
});

Route::get('/chat/agent/login', [ChatAgentLoginController::class, 'create'])->name('chat.agent.login');
Route::post('/chat/agent/login', [ChatAgentLoginController::class, 'store'])->middleware('throttle:5,1')->name('chat.agent.login.store');
Route::prefix('chat/agent')
    ->name('chat.agent.')
    ->middleware(EnsureChatAgent::class)
    ->group(function () {
        Route::post('/availability', [AgentConversationController::class, 'heartbeat'])->name('availability');
        Route::post('/logout', [ChatAgentLoginController::class, 'destroy'])->name('logout');
        Route::get('/', [AgentConversationController::class, 'index'])->name('index');
        Route::get('/conversations/{conversation}', [AgentConversationController::class, 'show'])->name('conversations.show');
        Route::post('/conversations/{conversation}/take-over', [AgentConversationController::class, 'takeOver'])->name('conversations.take-over');
        Route::post('/conversations/{conversation}/close', [AgentConversationController::class, 'close'])->name('conversations.close');
        Route::post('/conversations/{conversation}/messages', [AgentConversationController::class, 'send'])->name('conversations.messages.store');
        Route::get('/conversations/{conversation}/messages', [AgentConversationController::class, 'updates'])->name('conversations.messages');
        Route::post('/conversations/{conversation}/suggestion', [AgentConversationController::class, 'suggestReply'])->name('conversations.suggestion');
    });
