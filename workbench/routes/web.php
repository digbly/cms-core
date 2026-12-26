<?php

use Illuminate\Support\Facades\Route;

// The package has no public site, while the admin and auth layouts link to `/`.
Route::redirect('/', '/'.config('app.admin_prefix', 'admin'));
