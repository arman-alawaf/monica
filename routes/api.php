<?php

use App\Domains\Contact\ManageTags\Api\Controllers\ContactController;
use App\Domains\Contact\ManageTags\Api\Controllers\ContactTagController;
use App\Domains\Contact\ManageTags\Api\Controllers\TagController;
use App\Domains\Settings\ManageUsers\Api\Controllers\UserController;
use App\Domains\Vault\ManageVault\Api\Controllers\VaultController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the bootstrap/app.php file and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    // users
    Route::get('user', [UserController::class, 'user']);
    Route::apiResource('users', UserController::class)->only(['index', 'show']);

    // vaults
    Route::apiResource('vaults', VaultController::class);

    // tags
    Route::apiResource('tags', TagController::class);

    // contacts
    Route::get('contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::get('contacts/{contact}', [ContactController::class, 'show'])->name('contacts.show');
    Route::post('contacts/{contact}/tags', [ContactTagController::class, 'store'])->name('contacts.tags.store');
    Route::delete('contacts/{contact}/tags/{tag}', [ContactTagController::class, 'destroy'])->name('contacts.tags.destroy');
});
