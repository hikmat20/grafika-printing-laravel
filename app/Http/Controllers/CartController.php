<?php

namespace App\Http\Controllers;

use App\Models\Region;
use App\Models\Service;
use App\Support\Cart;
use App\Support\Shipping;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Cart $cart, Shipping $shipping): View
    {
        return view('pages.cart', [
            'lines' => $cart->lines(),
            'total' => $cart->total(),
            'regions' => Region::orderBy('province')->orderBy('city')->get()->groupBy('province'),
            'pickup' => $shipping->pickupEnabled(),
            'allCouriers' => $shipping->allCourierServices(),
            'grams' => $shipping->weightGram($cart->lines()),
            'seo' => [
                'title' => setting('tenant.seo.pages.cart.title'),
                'description' => setting('tenant.seo.pages.cart.description'),
            ],
        ]);
    }

    public function add(Request $request, Cart $cart): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'exists:services,slug'],
            'options' => ['nullable', 'array'],
            'options.*' => ['nullable', 'string', 'max:100'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:'.Cart::MAX_QTY],
            'go' => ['nullable', 'boolean'],
        ]);

        $service = Service::active()->where('slug', $data['slug'])->firstOrFail();
        $cart->add($service, $data['options'] ?? [], (int) ($data['qty'] ?? 1));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Layanan berhasil ditambahkan ke keranjang.',
                'count' => $cart->count(),
                'total' => $cart->total(),
                'redirect' => $request->boolean('go') ? route('cart.index') : null,
            ]);
        }

        if ($request->boolean('go')) {
            return redirect()->route('cart.index');
        }

        return back()->with('cart_added', 'Layanan berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, string $key, Cart $cart): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_QTY]]);
        $cart->update($key, (int) $data['qty']);

        // Tombol plus/minus di keranjang memperbarui jumlah tanpa memuat ulang halaman.
        if ($request->expectsJson()) {
            $line = $cart->lines([$key])->first();

            return response()->json([
                'removed' => ! $line,
                'qty' => $line?->qty ?? 0,
                'unit_price' => $line?->unit_price ?? 0,
                'subtotal' => $line?->subtotal ?? 0,
                'count' => $cart->count(),
                'total' => $cart->total(),
            ]);
        }

        return redirect()->route('cart.index');
    }

    public function remove(string $key, Cart $cart): RedirectResponse
    {
        $cart->remove($key);

        return redirect()->route('cart.index');
    }
}
