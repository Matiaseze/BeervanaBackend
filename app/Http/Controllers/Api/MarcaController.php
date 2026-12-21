<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Marca;

class MarcaController extends Controller
{
    public function index()
    {
        // Cambia muy de vez en cuando: se cachea más tiempo que el catálogo.
        return response()->json(Marca::orderBy('nombre')->get())
            ->header('Cache-Control', 'public, max-age=0, s-maxage=300, stale-while-revalidate=3600');
    }
}
