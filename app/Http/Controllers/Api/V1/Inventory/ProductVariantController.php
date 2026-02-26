<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ProductVariantController extends Controller
{
    /**
     * List all variants for a product
     */
    public function index(string $companyId, string $productId)
    {
        $product = Product::where('company_id', $companyId)->findOrFail($productId);

        $variants = $product->variants()
            ->with('attributeValues.attribute')
            ->orderBy('sku')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $variants,
        ]);
    }

    /**
     * Store a new product variant
     */
    public function store(Request $request, string $companyId, string $productId)
    {
        $product = Product::where('company_id', $companyId)->findOrFail($productId);

        $validator = Validator::make($request->all(), [
            'sku' => 'required|string|max:50',
            'barcode' => 'nullable|string|max:50',
            'price' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'stock' => 'numeric|min:0',
            'attribute_value_ids' => 'required|array|min:1',
            'attribute_value_ids.*' => 'uuid|exists:attribute_values,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Check for duplicate SKU within product
        $skuExists = ProductVariant::where('product_id', $productId)
            ->where('sku', $request->sku)
            ->exists();

        if ($skuExists) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una variante con este SKU',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $variant = ProductVariant::create([
                'product_id' => $productId,
                'sku' => $request->sku,
                'barcode' => $request->barcode,
                'price' => $request->price,
                'cost' => $request->cost,
                'stock' => $request->stock ?? 0,
            ]);

            // Attach attribute values
            $variant->attributeValues()->attach($request->attribute_value_ids);

            // Mark product as having variants
            if (!$product->has_variants) {
                $product->has_variants = true;
                $product->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Variante creada exitosamente',
                'data' => $variant->load('attributeValues.attribute'),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al crear variante: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update a product variant
     */
    public function update(Request $request, string $companyId, string $productId, string $variantId)
    {
        $product = Product::where('company_id', $companyId)->findOrFail($productId);
        $variant = ProductVariant::where('product_id', $productId)->findOrFail($variantId);

        $validator = Validator::make($request->all(), [
            'sku' => 'string|max:50',
            'barcode' => 'nullable|string|max:50',
            'price' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'stock' => 'numeric|min:0',
            'is_active' => 'boolean',
            'attribute_value_ids' => 'array',
            'attribute_value_ids.*' => 'uuid|exists:attribute_values,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Check for duplicate SKU
        if ($request->has('sku') && $request->sku !== $variant->sku) {
            $skuExists = ProductVariant::where('product_id', $productId)
                ->where('sku', $request->sku)
                ->where('id', '!=', $variantId)
                ->exists();

            if ($skuExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe una variante con este SKU',
                ], 422);
            }
        }

        $variant->fill($request->only(['sku', 'barcode', 'price', 'cost', 'stock', 'is_active']));
        $variant->save();

        // Update attribute values if provided
        if ($request->has('attribute_value_ids')) {
            $variant->attributeValues()->sync($request->attribute_value_ids);
        }

        return response()->json([
            'success' => true,
            'message' => 'Variante actualizada exitosamente',
            'data' => $variant->load('attributeValues.attribute'),
        ]);
    }

    /**
     * Delete a product variant
     */
    public function destroy(string $companyId, string $productId, string $variantId)
    {
        $product = Product::where('company_id', $companyId)->findOrFail($productId);
        $variant = ProductVariant::where('product_id', $productId)->findOrFail($variantId);

        $variant->delete();

        // Check if product still has variants
        $remainingVariants = ProductVariant::where('product_id', $productId)->count();
        if ($remainingVariants === 0) {
            $product->has_variants = false;
            $product->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Variante eliminada exitosamente',
        ]);
    }

    /**
     * Bulk create variants from attribute combinations
     */
    public function bulkCreate(Request $request, string $companyId, string $productId)
    {
        $product = Product::where('company_id', $companyId)->findOrFail($productId);

        $validator = Validator::make($request->all(), [
            'variants' => 'required|array|min:1',
            'variants.*.sku' => 'required|string|max:50',
            'variants.*.price' => 'nullable|numeric|min:0',
            'variants.*.stock' => 'numeric|min:0',
            'variants.*.attribute_value_ids' => 'required|array|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $created = [];
            foreach ($request->variants as $variantData) {
                $variant = ProductVariant::create([
                    'product_id' => $productId,
                    'sku' => $variantData['sku'],
                    'price' => $variantData['price'] ?? null,
                    'stock' => $variantData['stock'] ?? 0,
                ]);
                $variant->attributeValues()->attach($variantData['attribute_value_ids']);
                $created[] = $variant->load('attributeValues');
            }

            $product->has_variants = true;
            $product->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => count($created) . ' variantes creadas exitosamente',
                'data' => $created,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al crear variantes: ' . $e->getMessage(),
            ], 500);
        }
    }
}
