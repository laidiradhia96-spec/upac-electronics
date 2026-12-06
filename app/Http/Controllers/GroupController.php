<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(): View
    {
        return view('notre-groupe');
    }
}
