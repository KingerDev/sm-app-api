<?php

use Illuminate\Support\Facades\Route;

// Verejná stránka bez prihlásenia — odkazuje na ňu záznam appky v obchode.
// Musí byť pred SPA cestou, inak by ju zhltla.
Route::view('/privacy', 'privacy');

// SPA — všetky ne-API cesty obsluhuje React aplikácia.
Route::view('/{any?}', 'app')->where('any', '^(?!api|storage|sanctum).*$');
