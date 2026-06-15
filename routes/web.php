<?php

use Illuminate\Support\Facades\Route;

// Serve the Vue single-page app for every non-API route; Vue Router takes over.
Route::view('/', 'app');
Route::view('/{any}', 'app')->where('any', '^(?!api|up|build|storage).*$');
