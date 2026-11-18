<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Tienda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoritoController extends Controller
{
    public function index(Request $request, string $tipo): View
    {
        $items = $tipo === 'productos'
            ? $request->user()->productosFavoritos()->publicados()->with(['tienda', 'categoria', 'imagenPrincipal', 'activeOffer'])->orderByPivot('created_at', 'desc')->paginate(12)
            : $request->user()->tiendasFavoritas()->withCount(['productos' => fn ($q) => $q->publicados()])->orderByPivot('created_at', 'desc')->paginate(12);

        return view('comprador.favoritos', compact('items', 'tipo'));
    }

    public function store(Request $request, string $tipo, int $id): RedirectResponse|JsonResponse
    {
        $model = $tipo === 'productos' ? Producto::publicados()->findOrFail($id) : Tienda::findOrFail($id);
        abort_if(($tipo === 'productos' ? $model->tienda?->id_vendedor : $model->id_vendedor) === $request->user()->id, 403, 'No puede marcar sus propios productos o su propia tienda como favoritos.');
        $relation = $tipo === 'productos' ? $request->user()->productosFavoritos() : $request->user()->tiendasFavoritas();
        // Composite primary keys make repeated saves idempotent, including concurrent requests.
        $added = $request->user()->getConnection()->table($relation->getTable())->insertOrIgnore([
            'id_usuario' => $request->user()->id,
            $tipo === 'productos' ? 'id_producto' : 'id_tienda' => $model->getKey(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $store = $tipo === 'productos' ? $model->tienda : $model;
        if ($added && $store->id_vendedor !== $request->user()->id) {
            $store->user?->notify(new \App\Notifications\BuyerActivityNotification('Nuevo favorito', $tipo === 'productos' ? 'Un comprador guardó '.$model->nombre_producto.' en sus favoritos.' : 'Un comprador guardó su tienda en sus favoritos.', route('vendedor.dashboard')));
        }

        return $this->response($request, true, 'Agregado a sus favoritos.');
    }

    public function destroy(Request $request, string $tipo, int $id): RedirectResponse|JsonResponse
    {
        $relation = $tipo === 'productos' ? $request->user()->productosFavoritos() : $request->user()->tiendasFavoritas();
        $relation->detach($id);

        return $this->response($request, false, 'Eliminado de sus favoritos.');
    }

    private function response(Request $request, bool $saved, string $message): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['saved' => $saved, 'message' => $message])
            : back()->with('status', $message);
    }
}
