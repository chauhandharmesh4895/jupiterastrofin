<?php

use Illuminate\Support\Facades\Route;

// There is no public website: admin pages live in routes/admin.php and APIs in routes/api.php.
Route::get('/', fn () => redirect()->route('admin.login'));
Route::get('favicon.ico', fn () => redirect(site_favicon_url(site_setting())));
