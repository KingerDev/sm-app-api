<?php

use App\Http\Controllers\AppLinksController;
use Illuminate\Support\Facades\Route;

// Verejná stránka bez prihlásenia — odkazuje na ňu záznam appky v obchode.
// Musí byť pred SPA cestou, inak by ju zhltla.
Route::view('/privacy', 'privacy');

// Overenie domény pre odkazy z NFC nálepiek; tiež pred SPA cestou.
Route::get('/.well-known/apple-app-site-association', [AppLinksController::class, 'apple']);
Route::get('/.well-known/assetlinks.json', [AppLinksController::class, 'android']);

// SPA — všetky ne-API cesty obsluhuje React aplikácia.
Route::view('/{any?}', 'app')->where('any', '^(?!api|storage|sanctum).*$');
