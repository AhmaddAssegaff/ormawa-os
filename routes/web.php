<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Workspace\AttachmentController;
use App\Http\Controllers\Workspace\DashboardController;
use App\Http\Controllers\Workspace\FunctionalRoleController;
use App\Http\Controllers\Workspace\GroupController;
use App\Http\Controllers\Workspace\HandoverController;
use App\Http\Controllers\Workspace\MemberController;
use App\Http\Controllers\Workspace\OnboardingController;
use App\Http\Controllers\Workspace\StructureController;
use App\Http\Controllers\Workspace\WorkspaceSwitchController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $organization = auth()->user()?->firstOrganization();

    return $organization
        ? redirect()->route('workspace.dashboard', $organization)
        : redirect()->route('onboarding');
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/onboarding', [OnboardingController::class, 'index'])->name('onboarding');
    Route::post('/onboarding', [OnboardingController::class, 'storeOrganization'])->name('onboarding.store');
    Route::post('/onboarding/join', [OnboardingController::class, 'joinByCode'])->name('onboarding.join');

    Route::post('/groups/switch', [WorkspaceSwitchController::class, 'store'])->name('groups.switch');

    Route::prefix('/workspace/{organization}')
        ->middleware(['workspace'])
        ->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'show'])->name('workspace.dashboard');
            Route::get('/struktur', [StructureController::class, 'index'])->name('workspace.struktur');

            Route::post('/groups', [GroupController::class, 'store'])->middleware('active-period')->name('workspace.groups.store');
            Route::put('/groups/{group}', [GroupController::class, 'update'])->middleware('active-period')->name('workspace.groups.update');
            Route::patch('/groups/{group}', [GroupController::class, 'update'])->name('workspace.groups.patch');
            Route::delete('/groups/{group}', [GroupController::class, 'destroy'])->middleware('active-period')->name('workspace.groups.destroy');

            Route::post('/members', [MemberController::class, 'store'])->middleware('active-period')->name('workspace.members.store');
            Route::put('/members/{membership}', [MemberController::class, 'update'])->middleware('active-period')->name('workspace.members.update');
            Route::patch('/members/{membership}', [MemberController::class, 'update'])->name('workspace.members.patch');
            Route::delete('/members/{membership}', [MemberController::class, 'destroy'])->middleware('active-period')->name('workspace.members.destroy');
            Route::delete('/invitations/{invitation}', [MemberController::class, 'destroyInvitation'])->middleware('active-period')->name('workspace.invitations.destroy');

            Route::post('/roles', [FunctionalRoleController::class, 'store'])->middleware('active-period')->name('workspace.roles.store');
            Route::put('/roles/{role}', [FunctionalRoleController::class, 'update'])->middleware('active-period')->name('workspace.roles.update');
            Route::patch('/roles/{role}', [FunctionalRoleController::class, 'update'])->name('workspace.roles.patch');
            Route::delete('/roles/{role}', [FunctionalRoleController::class, 'destroy'])->middleware('active-period')->name('workspace.roles.destroy');

            Route::get('/arsip', [AttachmentController::class, 'index'])->name('workspace.arsip');
            Route::get('/arsip/create', [AttachmentController::class, 'create'])->name('workspace.arsip.create');
            Route::post('/arsip', [AttachmentController::class, 'store'])->middleware('active-period')->name('workspace.arsip.store');
            Route::get('/arsip/{attachment}/edit', [AttachmentController::class, 'edit'])->name('workspace.arsip.edit');
            Route::put('/arsip/{attachment}', [AttachmentController::class, 'update'])->middleware('active-period')->name('workspace.arsip.update');
            Route::patch('/arsip/{attachment}', [AttachmentController::class, 'update'])->name('workspace.arsip.patch');
            Route::delete('/arsip/{attachment}', [AttachmentController::class, 'destroy'])->middleware('active-period')->name('workspace.arsip.destroy');
            Route::get('/arsip/{attachment}/download', [AttachmentController::class, 'download'])->name('workspace.arsip.download');

            Route::get('/serah-terima', [HandoverController::class, 'index'])->name('workspace.serah-terima');
            Route::post('/serah-terima', [HandoverController::class, 'store'])->middleware('active-period')->name('workspace.serah-terima.store');

            Route::post('/invite-code/rotate', [OnboardingController::class, 'rotateInviteCode'])->middleware('active-period')->name('workspace.invite-code.rotate');
        });
});

require __DIR__.'/auth.php';
