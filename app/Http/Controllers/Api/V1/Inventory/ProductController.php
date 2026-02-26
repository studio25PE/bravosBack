<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    /**
     * Lista todos los productos de la empresa
     */
    public function index(Request $request, string $companyId): JsonResponse
    {
        $query = Product::where('company_id', $companyId);

        // Búsqueda
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        // Filtro por categoría
        if ($request->has('category_id')) {
            $query->where('category_id', $request->get('category_id'));
        }

        // Filtro por tipo (producto/servicio)
        if ($request->has('type')) {
            $query->where('type', $request->get('type'));
        }

        // Filtro por estado de stock
        if ($request->has('stock_status')) {
            switch ($request->get('stock_status')) {
                case 'low':
                    $query->whereRaw('stock <= min_stock AND stock > 0');
                    break;
                case 'out':
                    $query->where('stock', 0);
                    break;
                case 'available':
                    $query->whereRaw('stock > min_stock');
                    break;
            }
        }

        // Filtro por estado activo
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Ordenamiento
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginación
        $perPage = $request->get('per_page', 15);
        $products = $query->with('category')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    /**
     * Crear un nuevo producto
     */
    public function store(Request $request, string $companyId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:product,service',
            'category_id' => 'nullable|uuid|exists:categories,id',
            'brand_id' => 'nullable|uuid|exists:brands,id',
            'unit_code' => 'required|string|max:10',
            'unit_name' => 'required|string|max:50',
            'sale_price' => 'required|numeric|min:0',
            'purchase_price' => 'nullable|numeric|min:0',
            'tax_type' => 'required|in:gravado,exonerado,inafecto,gratuito',
            'igv_percentage' => 'nullable|numeric',
            'stock' => 'nullable|numeric|min:0',
            'min_stock' => 'nullable|numeric|min:0',
            'barcode' => 'nullable|string|max:50',
            'sunat_code' => 'nullable|string|max:20',
            'image' => 'nullable|image|max:2048', // Max 2MB
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Verificar código único
        $exists = Product::where('company_id', $companyId)
            ->where('code', $request->code)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un producto con este código',
            ], 422);
        }

        // Handle Image - Priority: image_paths (immediate upload) > image file > image_url
        $imageUrl = null;
        
        if ($request->has('image_paths') && is_array($request->image_paths) && count($request->image_paths) > 0) {
            // Image was uploaded immediately - move from temp to permanent
            $tempPath = $request->image_paths[0];
            $newPath = \App\Http\Controllers\Api\V1\MediaController::moveTempFile($tempPath, 'products/' . $companyId);
            if ($newPath) {
                $imageUrl = config('app.url') . '/storage/' . $newPath;
            }
        } elseif ($request->has('image') && is_string($request->image) && str_starts_with($request->image, 'temp/')) {
            // Single image path from immediate upload
            $newPath = \App\Http\Controllers\Api\V1\MediaController::moveTempFile($request->image, 'products/' . $companyId);
            if ($newPath) {
                $imageUrl = config('app.url') . '/storage/' . $newPath;
            }
        } elseif ($request->hasFile('image')) {
            $file = $request->file('image');
            $path = $file->store('products/' . $companyId, 'public');
            $imageUrl = config('app.url') . '/storage/' . $path;
        } elseif ($request->image_url) {
            $imageUrl = $request->image_url;
        }

        $product = Product::create([
            'company_id' => $companyId,
            'code' => $request->code,
            'barcode' => $request->barcode,
            'name' => $request->name,
            'description' => $request->description,
            'type' => $request->type,
            'category_id' => $request->category_id,
            'brand_id' => $request->brand_id,
            'unit_code' => $request->unit_code,
            'unit_name' => $request->unit_name,
            'sale_price' => $request->sale_price,
            'purchase_price' => $request->purchase_price ?? 0,
            'tax_type' => $request->tax_type,
            'igv_percentage' => $request->igv_percentage ?? 18,
            'stock' => $request->stock ?? 0,
            'min_stock' => $request->min_stock ?? 0,
            'sunat_code' => $request->sunat_code,
            'image' => $imageUrl,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Producto creado exitosamente',
            'data' => $product->load('category'),
        ], 201);
    }

    /**
     * Mostrar un producto específico
     */
    public function show(string $companyId, string $productId): JsonResponse
    {
        $product = Product::where('company_id', $companyId)
            ->with(['category', 'brand'])
            ->findOrFail($productId);

        return response()->json([
            'success' => true,
            'data' => $product,
        ]);
    }

    /**
     * Actualizar un producto
     */
    public function update(Request $request, string $companyId, string $productId): JsonResponse
    {
        $product = Product::where('company_id', $companyId)->findOrFail($productId);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'nullable|uuid|exists:categories,id',
            'brand_id' => 'nullable|uuid|exists:brands,id',
            'unit_code' => 'sometimes|string|max:10',
            'unit_name' => 'sometimes|string|max:50',
            'sale_price' => 'sometimes|numeric|min:0',
            'purchase_price' => 'nullable|numeric|min:0',
            'tax_type' => 'sometimes|in:gravado,exonerado,inafecto,gratuito',
            'igv_percentage' => 'nullable|numeric',
            'min_stock' => 'nullable|numeric|min:0',
            'barcode' => 'nullable|string|max:50',
            'sunat_code' => 'nullable|string|max:20',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $request->only([
            'name',
            'description',
            'category_id',
            'brand_id',
            'unit_code',
            'unit_name',
            'sale_price',
            'purchase_price',
            'tax_type',
            'igv_percentage',
            'min_stock',
            'barcode',
            'sunat_code',
            'is_active',
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $path = $file->store('products/' . $companyId, 'public');
            $data['image'] = config('app.url') . '/storage/' . $path;
        }

        $product->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Producto actualizado exitosamente',
            'data' => $product->fresh()->load('category'),
        ]);
    }

    /**
     * Eliminar un producto (soft delete)
     */
    public function destroy(string $companyId, string $productId): JsonResponse
    {
        $product = Product::where('company_id', $companyId)->findOrFail($productId);

        // Solo desactivar si tiene movimientos
        if ($product->invoiceItems()->count() > 0) {
            $product->update(['is_active' => false]);
            return response()->json([
                'success' => true,
                'message' => 'Producto desactivado (tiene movimientos asociados)',
            ]);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Producto eliminado exitosamente',
        ]);
    }

    /**
     * Actualizar stock de un producto
     */
    public function updateStock(Request $request, string $companyId, string $productId): JsonResponse
    {
        $product = Product::where('company_id', $companyId)->findOrFail($productId);

        $validator = Validator::make($request->all(), [
            'quantity' => 'required|numeric',
            'type' => 'required|in:add,subtract,set',
            'reason' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $previousStock = $product->stock;

        switch ($request->type) {
            case 'add':
                $product->increment('stock', $request->quantity);
                break;
            case 'subtract':
                if ($product->stock < $request->quantity) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Stock insuficiente',
                    ], 422);
                }
                $product->decrement('stock', $request->quantity);
                break;
            case 'set':
                $product->update(['stock' => $request->quantity]);
                break;
        }

        return response()->json([
            'success' => true,
            'message' => 'Stock actualizado exitosamente',
            'data' => [
                'previous_stock' => $previousStock,
                'new_stock' => $product->fresh()->stock,
            ],
        ]);
    }

    /**
     * Búsqueda rápida para POS
     */
    public function search(Request $request, string $companyId): JsonResponse
    {
        $search = $request->get('q', '');

        $products = Product::where('company_id', $companyId)
            ->where('is_active', true)
            ->where('type', 'product')
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('barcode', $search);
            })
            ->limit(20)
            ->get(['id', 'code', 'barcode', 'name', 'sale_price', 'stock', 'unit_name']);

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }
}
