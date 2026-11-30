<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cerveza;
use Illuminate\Http\Request;

class CervezaController extends Controller
{
    public function index(Request $request)
    {
        $query = Cerveza::with('marca', 'estilo')->disponibles();

        if ($request->filled('marca_id')) {
            $query->where('marca_id', $request->marca_id);
        }

        if ($request->filled('estilo_id')) {
            $query->where('estilo_id', $request->estilo_id);
        }

        return response()->json(
            $query->orderBy('nombre')->get()
        );
    }

    public function show(string $id)
    {
        $cerveza = Cerveza::with('marca', 'estilo')
            ->conDisponibilidad()
            ->findOrFail($id);

        return response()->json($cerveza);
    }
}