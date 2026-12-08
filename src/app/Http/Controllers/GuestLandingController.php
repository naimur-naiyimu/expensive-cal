<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class GuestLandingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Guest/Entry');
    }
}
