<?php

namespace App\Controllers;

final class Venue109 extends BaseController
{
    public function sensors(): string
    {
        return view('c109/sensors');
    }

    public function index(): string
    {
        return view('c109/venue');
    }
}
