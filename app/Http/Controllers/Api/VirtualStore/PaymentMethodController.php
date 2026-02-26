<?php

namespace App\Http\Controllers\Api\VirtualStore;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\VirtualStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PaymentMethodController extends Controller
{
    /**
     * Get the store instance for the current authenticated user/company
     */
    protected function getStore($company)
    {
        return VirtualStore::where('company_id', $company->id ?? $company)->first();
    }

    public function index(Request $request, $company)
    {
        $store = $this->getStore($company);
        if (!$store) {
            return response()->json(['message' => 'Store not found'], 404);
        }

        $paymentMethods = PaymentMethod::where('store_id', $store->id)
            ->orderBy('sort_order')
            ->get()
            ->map(function ($method) {
                if ($method->qr_path) {
                    $method->qr_url = asset('storage/' . $method->qr_path);
                }
                return $method;
            });

        return response()->json([
            'data' => $paymentMethods
        ]);
    }

    public function store(Request $request, $company)
    {
        $store = $this->getStore($company);
        if (!$store) {
            return response()->json(['message' => 'Store not found'], 404);
        }

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(['wallet', 'bank'])],
            'provider' => ['required', 'string'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_name' => ['required', 'string', 'max:255'],
            'cci' => ['nullable', 'string', 'max:50'],
            'instructions' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'qr_image' => ['nullable', 'image', 'max:2048'], // 2MB max
        ]);

        $data = $request->except(['qr_image']);

        if ($request->hasFile('qr_image')) {
            $path = $request->file('qr_image')->store('payment-methods/qr', 'public');
            $data['qr_path'] = $path;
        }

        $data['store_id'] = $store->id;
        
        // Auto assign sort order (last)
        $lastSortOrder = PaymentMethod::where('store_id', $store->id)->max('sort_order') ?? 0;
        $data['sort_order'] = $lastSortOrder + 1;

        $paymentMethod = PaymentMethod::create($data);

        if ($paymentMethod->qr_path) {
            $paymentMethod->qr_url = asset('storage/' . $paymentMethod->qr_path);
        }

        return response()->json([
            'message' => 'Método de pago creado con éxito.',
            'data' => $paymentMethod
        ], 201);
    }

    public function show($company, PaymentMethod $paymentMethod)
    {
        if ($paymentMethod->qr_path) {
            $paymentMethod->qr_url = asset('storage/' . $paymentMethod->qr_path);
        }
        return response()->json(['data' => $paymentMethod]);
    }

    public function update(Request $request, $company, PaymentMethod $paymentMethod)
    {
        $validated = $request->validate([
            'type' => ['string', Rule::in(['wallet', 'bank'])],
            'provider' => ['string'],
            'account_number' => ['string', 'max:50'],
            'account_name' => ['string', 'max:255'],
            'cci' => ['nullable', 'string', 'max:50'],
            'instructions' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'qr_image' => ['nullable', 'image', 'max:2048'],
        ]);

        $data = $request->except(['qr_image']);

        if ($request->hasFile('qr_image')) {
            // Eliminar QR anterior si existe
            if ($paymentMethod->qr_path) {
                Storage::disk('public')->delete($paymentMethod->qr_path);
            }
            $path = $request->file('qr_image')->store('payment-methods/qr', 'public');
            $data['qr_path'] = $path;
        }

        $paymentMethod->update($data);

        if ($paymentMethod->qr_path) {
            $paymentMethod->qr_url = asset('storage/' . $paymentMethod->qr_path);
        }

        return response()->json([
            'message' => 'Método de pago actualizado con éxito.',
            'data' => $paymentMethod
        ]);
    }

    public function destroy($company, PaymentMethod $paymentMethod)
    {
        if ($paymentMethod->qr_path) {
            Storage::disk('public')->delete($paymentMethod->qr_path);
        }
        $paymentMethod->delete();

        return response()->json([
            'message' => 'Método de pago eliminado.'
        ]);
    }

    public function toggle($company, PaymentMethod $paymentMethod)
    {
        $paymentMethod->update([
            'is_active' => !$paymentMethod->is_active
        ]);

        return response()->json([
            'message' => 'Estado actualizado.',
            'data' => $paymentMethod
        ]);
    }

    public function reorder(Request $request, $company)
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:payment_methods,id',
            'items.*.sort_order' => 'required|integer'
        ]);

        foreach ($validated['items'] as $item) {
            PaymentMethod::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
        }

        return response()->json(['message' => 'Orden actualizado con éxito.']);
    }
}