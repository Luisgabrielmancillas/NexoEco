<?php

namespace App\Http\Controllers;

use App\Models\Apartado;
use App\Models\MercadoPagoAccount;
use App\Models\Producto;
use App\Services\MercadoPagoReservations;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApartadoController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['apartado' => ['nullable', 'uuid']]);
        $sellerArea = $request->routeIs('vendedor.*');
        $apartados = Apartado::where($sellerArea ? 'seller_id' : 'buyer_id', $request->user()->id)->when($request->filled('apartado'), fn ($q) => $q->whereKey($request->query('apartado')))->with(['buyer', 'seller', 'producto.imagenPrincipal'])->latest()->paginate(20)->withQueryString();
        $account = $sellerArea ? $request->user()->mercadoPagoAccount : null;
        $subscription = $sellerArea ? app(\App\Services\SellerBenefits::class)->subscription($request->user()) : null;

        return view('apartados.index', compact('apartados', 'sellerArea', 'account', 'subscription'));
    }

    public function store(Request $request, Producto $producto)
    {
        $request->validate(['acepto_condiciones' => ['required', 'accepted']]);
        DB::transaction(function () use ($request, $producto) {
            $product = Producto::whereKey($producto->getKey())->lockForUpdate()->firstOrFail();
            $seller = $product->tienda->user;
            abort_unless($product->apartados_activos && filled($product->apartado_condiciones), 404);
            abort_unless($seller && $seller->activo && $seller->tieneTipo('vendedor'), 404);
            abort_if($seller->id === $request->user()->id, 403);
            Apartado::firstOrCreate([
                'id_producto' => $product->getKey(), 'buyer_id' => $request->user()->id,
                'seller_id' => $seller->id, 'provider' => 'directo', 'fulfillment_status' => 'pendiente',
            ], [
                'merchant_id' => 'directo', 'producto_nombre' => $product->nombre_producto, 'monto' => 0, 'moneda' => 'MXN',
                'condiciones' => $product->apartado_condiciones, 'estado' => 'pendiente',
            ]);
        });
        return redirect()->route('apartados.index')->with('success', 'Apartado registrado sin cobro. Contacte al vendedor para confirmar la disponibilidad y acordar la entrega.');
    }

    public function resume(Request $request, Apartado $apartado, MercadoPagoReservations $payments)
    {
        abort_unless($apartado->buyer_id === $request->user()->id, 404);

        return redirect()->route('apartados.index')->with('success', 'Los apartados se coordinan directamente con el vendedor, sin cobro en la plataforma.');
    }

    public function returned(Request $request, Apartado $apartado, MercadoPagoReservations $payments)
    {
        abort_unless($apartado->buyer_id === $request->user()->id, 404);
        if ($apartado->provider === 'directo') { return redirect()->route('apartados.index'); }
        $request->validate(['payment_id' => ['nullable', 'regex:/^\d+$/'], 'collection_id' => ['nullable', 'regex:/^\d+$/']]);
        try {
            $payments->prepare($apartado);
            DB::transaction(function () use ($apartado, $payments, $request) {
                $payments->reconcile(Apartado::whereKey($apartado->id)->lockForUpdate()->firstOrFail(), $request->query('payment_id') ?: $request->query('collection_id'));
            });
        } catch (RequestException|ConnectionException $e) {
            return redirect()->route('apartados.index')->withErrors(['mercadopago' => 'Estamos esperando la confirmación de Mercado Pago. Actualice el estado de su apartado en unos momentos.']);
        }

        return redirect()->route('apartados.index')->with('success', $apartado->fresh()->estado === 'pagado' ? 'Su apartado está pagado. Hable con el vendedor para acordar la entrega.' : 'Regresó de Mercado Pago. Revise el estado de su apartado antes de continuar.');
    }

    public function sync(Request $request, Apartado $apartado, MercadoPagoReservations $payments)
    {
        abort_unless(Apartado::forUser($request->user())->whereKey($apartado->id)->exists(), 404);
        if ($apartado->provider === 'directo') { return back()->with('success', 'Apartado sin cobro. Coordine la entrega directamente con el vendedor.'); }
        try {
            $payments->prepare($apartado);
            DB::transaction(fn () => $payments->reconcile(Apartado::whereKey($apartado->id)->lockForUpdate()->firstOrFail()));
        } catch (RequestException|ConnectionException $e) {
            return back()->withErrors(['mercadopago' => 'No pudimos actualizar el pago. Intente más tarde.']);
        }

        return redirect()->route($apartado->buyer_id === $request->user()->id ? 'apartados.index' : 'vendedor.apartados.index')->with('success', 'Estado actualizado desde Mercado Pago.');
    }

    public function webhook(Request $request, MercadoPagoReservations $payments)
    {
        $paymentId = $payments->verifiedPaymentId($request);
        abort_unless($paymentId, 401);
        if ($request->input('type') !== 'payment') {
            return response()->json(['received' => true]);
        }
        $account = $request->query('account') ? MercadoPagoAccount::find($request->query('account')) : MercadoPagoAccount::where('mp_user_id', (string) $request->input('user_id'))->first();
        if (! $account) {
            return response()->json(['received' => true]);
        }
        $payment = $payments->webhookPayment($account, $paymentId);
        abort_unless((string) ($payment['id'] ?? '') === $paymentId, 422);
        $apartado = Apartado::whereKey($payment['external_reference'] ?? '')->where('provider', 'mercadopago')->where('seller_id', $account->user_id)->first();
        if ($apartado) {
            DB::transaction(fn () => $payments->applyPayment(Apartado::whereKey($apartado->id)->lockForUpdate()->firstOrFail(), $payment));
        }

        return response()->json(['received' => true]);
    }
}
