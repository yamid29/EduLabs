<?php

use App\Http\Controllers\Tickets\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::resource('tickets', TicketController::class);
