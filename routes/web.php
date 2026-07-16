<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredSchoolController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\School\DashboardController;
use App\Http\Controllers\School\DepartmentController;
use App\Http\Controllers\School\TicketController;
use App\Http\Controllers\School\UserController;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('frontend.home');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredSchoolController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredSchoolController::class, 'store']);
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{school}/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::prefix('school/{school}')->middleware(['tenant', 'tenant.auth'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('school.dashboard');
    Route::get('/tickets', [TicketController::class, 'index'])->name('school.tickets.index');
    Route::get('/my-tickets', [TicketController::class, 'index'])->name('school.my-tickets');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('school.tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('school.tickets.store');
    Route::get('/tickets/{ticketPublicId}', [TicketController::class, 'show'])->name('school.tickets.show');
    Route::patch('/tickets/{ticketPublicId}/assignment', [TicketController::class, 'assign'])->name('school.tickets.assign');
    Route::patch('/tickets/{ticketPublicId}/status', [TicketController::class, 'transition'])->name('school.tickets.transition');
    Route::post('/tickets/{ticketPublicId}/comments', [TicketController::class, 'comment'])->name('school.tickets.comments.store');
    Route::get('/users', [UserController::class, 'index'])->name('school.users.index');
    Route::post('/users', [UserController::class, 'store'])->name('school.users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('school.users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('school.users.update');
    Route::patch('/users/{user}/status', [UserController::class, 'status'])->name('school.users.status');
    Route::post('/users/invitations', [UserController::class, 'invite'])->name('school.users.invite');
    Route::get('/audit', [UserController::class, 'audit'])->name('school.audit.index');
    Route::get('/departments', [DepartmentController::class, 'index'])->name('school.departments.index');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('school.departments.store');
    Route::patch('/departments/routing', [DepartmentController::class, 'routing'])->name('school.departments.routing');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::prefix('school/{school}')->middleware(['tenant', 'guest'])->group(function (): void {
    Route::get('/invitation/{token}', [InvitationController::class, 'show'])->name('invitation.accept');
    Route::post('/invitation/{token}', [InvitationController::class, 'store'])->name('invitation.store');
});

Route::middleware('tenant')->get('/portal', function (TenantContext $context) {
    return response()->json([
        'tenant' => $context->tenant()->only(['id', 'name', 'slug']),
    ]);
});
