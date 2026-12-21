<?php

namespace App\Http\Controllers;

use App\Models\Food;
use Inertia\Inertia;

class MenuController extends Controller
{
    public function index()
    {
        return Inertia::render('Menu/Index', [
            // Unavailable foods are included so the page can show them greyed out.
            'foods' => Food::orderBy('category')->orderBy('name')->get(),
        ]);
    }
}
