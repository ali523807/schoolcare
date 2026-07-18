<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredSchoolController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\School\DashboardController;
use App\Http\Controllers\School\DepartmentController;
use App\Http\Controllers\School\ExcelController;
use App\Http\Controllers\School\NotificationController;
use App\Http\Controllers\School\SafeguardingController;
use App\Http\Controllers\School\SecurityController;
use App\Http\Controllers\School\SlaController;
use App\Http\Controllers\School\StudentController;
use App\Http\Controllers\School\TicketAttachmentController;
use App\Http\Controllers\School\TicketController;
use App\Http\Controllers\School\UserController;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('frontend.home');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredSchoolController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredSchoolController::class, 'store'])->middleware('throttle:sensitive-write');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{school}/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:password-reset')->name('password.update');
});

Route::prefix('school/{school}')->middleware(['tenant', 'tenant.auth', 'session.fresh'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('school.dashboard');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('school.notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])->name('school.notifications.read-all');
    Route::get('/notifications/{notification}', [NotificationController::class, 'read'])->name('school.notifications.read');
    Route::get('/tickets', [TicketController::class, 'index'])->name('school.tickets.index');
    Route::get('/my-tickets', [TicketController::class, 'index'])->name('school.my-tickets');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('school.tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('school.tickets.store');
    Route::get('/tickets/{ticketPublicId}', [TicketController::class, 'show'])->name('school.tickets.show');
    Route::patch('/tickets/{ticketPublicId}/assignment', [TicketController::class, 'assign'])->name('school.tickets.assign');
    Route::patch('/tickets/{ticketPublicId}/status', [TicketController::class, 'transition'])->name('school.tickets.transition');
    Route::post('/tickets/{ticketPublicId}/comments', [TicketController::class, 'comment'])->middleware('throttle:sensitive-write')->name('school.tickets.comments.store');
    Route::patch('/tickets/{ticketPublicId}/safeguarding', [SafeguardingController::class, 'update'])->name('school.safeguarding.update');
    Route::post('/tickets/{ticketPublicId}/safeguarding/participants', [SafeguardingController::class, 'addParticipant'])->name('school.safeguarding.participants.store');
    Route::delete('/tickets/{ticketPublicId}/safeguarding/participants/{participant}', [SafeguardingController::class, 'removeParticipant'])->name('school.safeguarding.participants.destroy');
    Route::post('/tickets/{ticketPublicId}/attachments', [TicketAttachmentController::class, 'store'])->middleware('throttle:file-operation')->name('school.tickets.attachments.store');
    Route::get('/attachments/{attachmentPublicId}', [TicketAttachmentController::class, 'download'])->name('school.tickets.attachments.download');
    Route::delete('/attachments/{attachmentPublicId}', [TicketAttachmentController::class, 'destroy'])->name('school.tickets.attachments.destroy');
    Route::get('/users', [UserController::class, 'index'])->name('school.users.index');
    Route::get('/students', [StudentController::class, 'index'])->name('school.students.index');
    Route::post('/students', [StudentController::class, 'store'])->name('school.students.store');
    Route::post('/students/academic-years', [StudentController::class, 'storeYear'])->name('school.students.years.store');
    Route::post('/students/classes', [StudentController::class, 'storeClass'])->name('school.students.classes.store');
    Route::post('/students/{student}/guardians', [StudentController::class, 'linkGuardian'])->name('school.students.guardians.store');
    Route::get('/excel/students/template', [ExcelController::class, 'studentTemplate'])->name('school.excel.students.template');
    Route::post('/excel/students/import', [ExcelController::class, 'importStudents'])->middleware('throttle:file-operation')->name('school.excel.students.import');
    Route::get('/excel/students/export', [ExcelController::class, 'exportStudents'])->name('school.excel.students.export');
    Route::get('/excel/tickets/export', [ExcelController::class, 'exportTickets'])->name('school.excel.tickets.export');
    Route::get('/sla', [SlaController::class, 'index'])->name('school.sla.index');
    Route::get('/security', SecurityController::class)->name('school.security.index');
    Route::post('/sla/policies', [SlaController::class, 'policy'])->name('school.sla.policies.store');
    Route::post('/sla/business-hours', [SlaController::class, 'hours'])->name('school.sla.hours.store');
    Route::post('/sla/holidays', [SlaController::class, 'holiday'])->name('school.sla.holidays.store');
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
    Route::post('/invitation/{token}', [InvitationController::class, 'store'])->middleware('throttle:sensitive-write')->name('invitation.store');
});

Route::middleware('tenant')->get('/portal', function (TenantContext $context) {
    return response()->json([
        'tenant' => $context->tenant()->only(['id', 'name', 'slug']),
    ]);
});
