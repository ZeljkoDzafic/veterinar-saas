<?php

use Illuminate\Support\Facades\Route;

// The product has no marketing site yet; send visitors to the practice panel.
Route::redirect('/', '/practice');
