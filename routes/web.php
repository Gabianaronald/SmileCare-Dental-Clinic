<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PatientController;

// HOME - accessible to everyone
Route::get('/', function () {
    return view('home');
})->name('home');

// LOGIN
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.submit');

// REGISTER
Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->name('register.submit');

// SERVICES - accessible to everyone
Route::get('/services', function () {
    return view('services');
})->name('services');

// AVAILABLE APPOINTMENT TIMES
Route::get('/book/available-times', [AppointmentController::class, 'availableTimes'])
    ->name('book.available-times');

// BOOKING
Route::middleware(['auth.custom', 'role:patient'])->group(function () {

    Route::get('/book', [AppointmentController::class, 'create'])
        ->name('book');

    Route::post('/book', [AppointmentController::class, 'store'])
        ->name('book.submit');

    Route::get('/patient/dashboard', [PatientController::class, 'index'])
        ->name('patient.dashboard');

    Route::post(
        '/patient/appointments/{id}/cancel',
        [AppointmentController::class, 'cancel']
    )->name('patient.appointments.cancel');

});

// ADMIN
Route::middleware(['auth.custom', 'role:admin'])->group(function () {

    Route::get('/admin/dashboard', [AdminController::class, 'index'])
        ->name('admin.dashboard');

    Route::post(
        '/admin/appointments/{id}/{status}',
        [AdminController::class, 'updateStatus']
    )->name('admin.appointments.update');

    // DOWNLOAD JSON DATA
    Route::get('/admin/export/{filename}', [AdminController::class, 'exportData'])
        ->name('admin.export');

});

// LOGOUT - only logged-in users
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth.custom')
    ->name('logout');
