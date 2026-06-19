<?php

use App\Http\Controllers\AttendeeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/events-visual-1')->name('home');

// Legacy table listing + JSON feeds. Specific paths must precede the
// `events/{event}` wildcard so they are not captured as an id.
Route::get('events', [EventController::class, 'index'])->name('events.index');
Route::get('events/data', [EventController::class, 'data'])->name('events.data');
Route::get('events/map-data', [EventController::class, 'mapData'])->name('events.map-data');
Route::get('events/filters', [EventController::class, 'filters'])->name('events.filters');

// The two visual browsing layouts.
Route::get('events-visual-1', [EventController::class, 'visualOne'])->name('events.visual1');
Route::get('events-visual-2', [EventController::class, 'visualTwo'])->name('events.visual2');

Route::get('events/{event}', [EventController::class, 'show'])->name('events.show');

// Open attendee registration — rate limited to deter spam of the mail-sending
// endpoint, plus a honeypot field in the request validation.
Route::post('events/{event}/attendees', [AttendeeController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('events.attendees.store');

Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

require __DIR__.'/settings.php';
