<?php

use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\Beheer\CategoryController;
use App\Http\Controllers\Beheer\QuickLinkController;
use App\Http\Controllers\Beheer\UserController;
use App\Http\Controllers\FileUploadController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PresenceController;
use App\Http\Controllers\TrafficLightController;
use App\Http\Controllers\UserFileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    // Startpagina van het intranet.
    Route::get('/', HomeController::class)->name('home');

    // Wie is er? Aanwezigheid op basis van gekoppelde agenda's.
    Route::get('aanwezigheid', PresenceController::class)->name('presence.index');
    Route::put('stoplicht', [TrafficLightController::class, 'update'])->name('light.update');

    // Berichten: iedereen met een account kan lezen.
    Route::get('berichten', [PostController::class, 'index'])->name('posts.index');

    // Berichten plaatsen: posters en beheerders. Posters mogen alleen hun eigen berichten aanpassen.
    Route::middleware('can:post')->group(function () {
        Route::get('berichten/nieuw', [PostController::class, 'create'])->name('posts.create');
        Route::get('berichten/ziekmelding', [AbsenceController::class, 'create'])->name('absences.create');
        Route::post('berichten/ziekmelding', [AbsenceController::class, 'store'])->name('absences.store');
        Route::get('berichten/{post}/ziekmelding', [AbsenceController::class, 'edit'])->name('absences.edit');
        Route::put('berichten/{post}/ziekmelding', [AbsenceController::class, 'update'])->name('absences.update');
        Route::post('berichten', [PostController::class, 'store'])->name('posts.store');
        Route::get('berichten/{post}/bewerken', [PostController::class, 'edit'])->name('posts.edit');
        Route::put('berichten/{post}', [PostController::class, 'update'])->name('posts.update');
        Route::delete('berichten/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
        Route::delete('bijlagen/{attachment}', [PostController::class, 'destroyAttachment'])->name('attachments.destroy');
    });

    Route::get('berichten/{post}', [PostController::class, 'show'])->name('posts.show');
    Route::get('bijlagen/{attachment}', [PostController::class, 'downloadAttachment'])->name('attachments.download');

    // Mijn bestanden: een eigen map per gebruiker.
    Route::get('bestanden', [UserFileController::class, 'index'])->name('files.index');
    Route::get('bestanden/{file}', [UserFileController::class, 'download'])->name('files.download');
    Route::put('bestanden/{file}/delen', [UserFileController::class, 'share'])->name('files.share');
    Route::delete('bestanden/{file}/gedeeld-met-mij', [UserFileController::class, 'leave'])->name('files.leave');
    Route::delete('bestanden/{file}', [UserFileController::class, 'destroy'])->name('files.destroy');

    // Grote bestanden uploaden in stukjes.
    Route::post('uploads', [FileUploadController::class, 'start'])->name('uploads.start');
    Route::post('uploads/{upload}/stuk', [FileUploadController::class, 'chunk'])->name('uploads.chunk');
    Route::post('uploads/{upload}/klaar', [FileUploadController::class, 'finish'])->name('uploads.finish');
    Route::delete('uploads/{upload}', [FileUploadController::class, 'cancel'])->name('uploads.cancel');

    // Beheer: alleen voor beheerders.
    Route::middleware('can:admin')->prefix('beheer')->name('admin.')->group(function () {
        Route::get('gebruikers', [UserController::class, 'index'])->name('users.index');
        Route::post('gebruikers', [UserController::class, 'store'])->name('users.store');
        Route::get('gebruikers/{user}/bewerken', [UserController::class, 'edit'])->name('users.edit');
        Route::put('gebruikers/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('gebruikers/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('gebruikers/{user}/deactiveren', [UserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('gebruikers/{user}/activeren', [UserController::class, 'activate'])->name('users.activate');

        Route::get('categorieen', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('categorieen', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('categorieen/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('categorieen/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('snelle-links', [QuickLinkController::class, 'index'])->name('links.index');
        Route::post('snelle-links', [QuickLinkController::class, 'store'])->name('links.store');
        Route::put('snelle-links/{link}', [QuickLinkController::class, 'update'])->name('links.update');
        Route::post('snelle-links/{link}/verplaatsen', [QuickLinkController::class, 'move'])->name('links.move');
        Route::delete('snelle-links/{link}', [QuickLinkController::class, 'destroy'])->name('links.destroy');
    });
});

require __DIR__.'/settings.php';
