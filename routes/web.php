<?php

use App\Http\Controllers\Tickets\TicketController;
use App\Http\Controllers\Tickets\TicketAssistantController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::resource('tickets', TicketController::class);

Route::post('tickets/assistant/suggestions', [TicketAssistantController::class, 'suggest'])
    ->name('tickets.assistant.suggestions');
Route::get('tickets/{ticket}/assistant', [TicketAssistantController::class, 'analyze'])
    ->name('tickets.assistant.analyze');
Route::post('tickets/{ticket}/assistant/questions', [TicketAssistantController::class, 'ask'])
    ->name('tickets.assistant.questions');
