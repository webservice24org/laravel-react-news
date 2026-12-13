<?php

use Illuminate\Support\Facades\Route;

test('public registration routes remain disabled', function () {
    $this->assertFalse(Route::has('register'));
    $this->assertFalse(Route::has('register.store'));
});
