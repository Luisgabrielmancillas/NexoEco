<?php

namespace App\Http\Controllers;

use App\Models\Opinion;
use App\Models\Producto;
use App\Models\ReporteContenido;
use Illuminate\Http\Request;

class ContentReportController extends Controller
{
    public function store(Request $request, string $tipo, int $id)
    {
        $model = ($tipo === 'productos' ? Producto::publicados() : Opinion::publicadas())->findOrFail($id);
        $data = $request->validate([
            'categoria' => ['required', 'in:contenido_inapropiado,informacion_falsa,spam,otro'],
            'motivo' => ['required', 'string', 'min:10', 'max:2000'],
        ], ['motivo.min' => 'Describa lo ocurrido con al menos 10 caracteres.']);
        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $tipo, $model, $data) {
            $report = ReporteContenido::firstOrCreate(['id_usuario' => $request->user()->id, 'tipo' => $tipo, 'id_contenido' => $model->getKey()], $data);
            $report = ReporteContenido::whereKey($report->id)->lockForUpdate()->firstOrFail();
            if ($report->estado === 'resuelto') {
                $report->forceFill($data + ['estado' => 'abierto', 'respuesta' => null, 'id_moderador' => null, 'fecha_resolucion' => null])->save();
            }
        });

        return back()->with('status', 'Su reporte se envió al equipo de moderación. Podrá recibir la respuesta en sus notificaciones.');
    }
}
