<?php

namespace App\Http\Controllers;

use App\Models\Cerveza;
use App\Models\Estilo;
use App\Models\Marca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Support\Str;



class CervezaController extends Controller
{

    public function index(Request $request)
    {
        $marcas = Marca::orderBy('nombre')->get();
        $estilos = Estilo::orderBy('nombre')->get();

        $cervezas = Cerveza::with('marca', 'estilo');

        if ($request->filled('marca_id')) {
            $cervezas->where('marca_id', $request->marca_id);
        }

        if ($request->filled('estilo_id')) {
            $cervezas->where('estilo_id', $request->estilo_id);
        }

        //$cervezas = $cervezas->get();
        $cervezas = $cervezas->paginate(5)->withQueryString();

        return view('cervezas.index', compact('cervezas', 'marcas', 'estilos'));
    }

    public function create()
    {
        $marcas = Marca::all();
        $estilos = Estilo::all();

        return view('cervezas.create', compact('marcas', 'estilos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:50',
            'precio' => 'required|numeric',
            'marca_id' => 'required|exists:marcas,id',
            'graduacion' => 'required|numeric',
            'tipo_envase' => 'required|string|max:20',
            'estilo_id' => 'required|exists:estilos,id',
            'ibu' => 'required|numeric',
            'capacidad' => 'required|string|max:20',
            'imagen' => 'required|image|mimes:png,jpg,jpeg|max:2048',
            'stock' => 'required|numeric',
            'descripcion' => 'nullable|string',
        ]);

        $promocion = $this->validarPromocion($request);

        if (!$request->hasFile('imagen')) {
            return back()->withErrors(['imagen' => 'La imagen no se subió correctamente.']);
        }

        #$filename = 'cervezas/' . Str::uuid() . '.' . $request->file('imagen')->getClientOriginalExtension();
        $filename = $request->nombre . Str::uuid();
        $path = Storage::disk('cloudinary')->put($filename, $request->file('imagen'));

        $url = Storage::disk('cloudinary')->url($path);

        Cerveza::create([
            ...$promocion,
            'nombre' => $request->nombre,
            'precio' => $request->precio,
            'marca_id' => $request->marca_id,
            'graduacion' => $request->graduacion,
            'tipo_envase' => $request->tipo_envase,
            'estilo_id' => $request->estilo_id,
            'ibu' => $request->ibu,
            'capacidad' => $request->capacidad,
            'imagen' => $url,
            'image_public_id' => $path,
            'stock' => $request->stock,
            'descripcion' => $request->descripcion,
        ]);

        return redirect()->route('cervezas.index')->with('success', 'Cerveza creada exitosamente');
    }

    public function show(Cerveza $cerveza)
    {
        return view('cervezas.show', compact('cerveza'));
    }

    public function edit(Cerveza $cerveza)
    {
        $marcas = Marca::all();
        $estilos = Estilo::all();

        return view('cervezas.edit', compact('cerveza', 'marcas', 'estilos'));
    }

    public function update(Request $request, Cerveza $cerveza)
    {
        $request->validate([
            'nombre' => 'required|string|max:50',
            'precio' => 'required|numeric',
            'marca_id' => 'required|exists:marcas,id',
            'graduacion' => 'required|numeric',
            'tipo_envase' => 'required|string|max:20',
            'estilo_id' => 'required|exists:estilos,id',
            'ibu' => 'required|numeric',
            'capacidad' => 'required|string|max:20',
            'imagen' => 'nullable|image|mimes:jpg,png,jpeg|max:2048',
            'stock' => 'required|numeric',
            'descripcion' => 'nullable|string',
        ]);

        $promocion = $this->validarPromocion($request);

        if ($request->hasFile('imagen')) {

            if ($cerveza->image_public_id) {
                Storage::disk('cloudinary')->delete($cerveza->image_public_id);
            }

            $filename = $request->nombre . Str::uuid();
            $path = Storage::disk('cloudinary')->put($filename, $request->file('imagen'));

            $url = Storage::disk('cloudinary')->url($path);

            $cerveza->imagen = $url;
            $cerveza->image_public_id = $path;
        }

        // Actualizar los demás campos
        $cerveza->fill($request->except(['imagen', 'destacado', 'orden_destacado', 'precio_oferta', 'oferta_desde', 'oferta_hasta']));
        $cerveza->fill($promocion);
        $cerveza->save();

        return redirect()->route('cervezas.index')->with('success', 'Cerveza actualizada exitosamente');
    }

    private function validarPromocion(Request $request): array
    {
        $datos = $request->validate([
            'precio_oferta' => 'nullable|numeric|min:0.01|lt:precio',
            'oferta_desde' => 'nullable|required_with:precio_oferta|date',
            'oferta_hasta' => 'nullable|required_with:precio_oferta|date|after:oferta_desde',
        ]);

        return [
            'precio_oferta' => $datos['precio_oferta'] ?? null,
            'oferta_desde' => isset($datos['precio_oferta']) ? $datos['oferta_desde'] : null,
            'oferta_hasta' => isset($datos['precio_oferta']) ? $datos['oferta_hasta'] : null,
        ];
    }

    public function destroy(Cerveza $cerveza)
    {
        // Eliminar imagen de Cloudinary si existe
        if ($cerveza->image_public_id) {
            Storage::disk('cloudinary')->delete($cerveza->image_public_id);
        }

        $cerveza->delete();

        return redirect()->route('cervezas.index')->with('success', 'Cerveza eliminada exitosamente');
    }
}
