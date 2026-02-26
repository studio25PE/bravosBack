<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AttributeController extends Controller
{
    /**
     * List all attributes for a company
     */
    public function index(string $companyId)
    {
        $attributes = Attribute::where('company_id', $companyId)
            ->with('values')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $attributes,
        ]);
    }

    /**
     * Store a new attribute with optional values
     */
    public function store(Request $request, string $companyId)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'type' => 'in:text,color,number',
            'values' => 'array',
            'values.*.value' => 'required|string|max:100',
            'values.*.color_code' => 'nullable|string|max:10',
            'values.*.sort_order' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $slug = Str::slug($request->name);

        // Check for existing slug
        $exists = Attribute::where('company_id', $companyId)
            ->where('slug', $slug)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un atributo con este nombre',
            ], 422);
        }

        $attribute = Attribute::create([
            'company_id' => $companyId,
            'name' => $request->name,
            'slug' => $slug,
            'type' => $request->type ?? 'text',
            'sort_order' => $request->sort_order ?? 0,
        ]);

        // Create values if provided
        if ($request->has('values')) {
            foreach ($request->values as $index => $valueData) {
                AttributeValue::create([
                    'attribute_id' => $attribute->id,
                    'value' => $valueData['value'],
                    'color_code' => $valueData['color_code'] ?? null,
                    'sort_order' => $valueData['sort_order'] ?? $index,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Atributo creado exitosamente',
            'data' => $attribute->load('values'),
        ], 201);
    }

    /**
     * Show a single attribute
     */
    public function show(string $companyId, string $id)
    {
        $attribute = Attribute::where('company_id', $companyId)
            ->with(['values', 'categories'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $attribute,
        ]);
    }

    /**
     * Update an attribute
     */
    public function update(Request $request, string $companyId, string $id)
    {
        $attribute = Attribute::where('company_id', $companyId)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'string|max:100',
            'type' => 'in:text,color,number',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($request->has('name') && $request->name !== $attribute->name) {
            $slug = Str::slug($request->name);
            $exists = Attribute::where('company_id', $companyId)
                ->where('slug', $slug)
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe un atributo con este nombre',
                ], 422);
            }
            $attribute->slug = $slug;
        }

        $attribute->fill($request->only(['name', 'type', 'is_active', 'sort_order']));
        $attribute->save();

        return response()->json([
            'success' => true,
            'message' => 'Atributo actualizado exitosamente',
            'data' => $attribute->load('values'),
        ]);
    }

    /**
     * Delete an attribute
     */
    public function destroy(string $companyId, string $id)
    {
        $attribute = Attribute::where('company_id', $companyId)->findOrFail($id);
        $attribute->delete();

        return response()->json([
            'success' => true,
            'message' => 'Atributo eliminado exitosamente',
        ]);
    }

    /**
     * Add a value to an attribute
     */
    public function addValue(Request $request, string $companyId, string $attributeId)
    {
        $attribute = Attribute::where('company_id', $companyId)->findOrFail($attributeId);

        $validator = Validator::make($request->all(), [
            'value' => 'required|string|max:100',
            'color_code' => 'nullable|string|max:10',
            'sort_order' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Check for duplicate value
        $exists = AttributeValue::where('attribute_id', $attributeId)
            ->where('value', $request->value)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Este valor ya existe para el atributo',
            ], 422);
        }

        $value = AttributeValue::create([
            'attribute_id' => $attributeId,
            'value' => $request->value,
            'color_code' => $request->color_code,
            'sort_order' => $request->sort_order ?? $attribute->values()->count(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Valor agregado exitosamente',
            'data' => $value,
        ], 201);
    }

    /**
     * Update an attribute value
     */
    public function updateValue(Request $request, string $companyId, string $attributeId, string $valueId)
    {
        // Verify attribute belongs to company
        Attribute::where('company_id', $companyId)->findOrFail($attributeId);

        $value = AttributeValue::where('attribute_id', $attributeId)->findOrFail($valueId);

        $validator = Validator::make($request->all(), [
            'value' => 'string|max:100',
            'color_code' => 'nullable|string|max:10',
            'sort_order' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $value->fill($request->only(['value', 'color_code', 'sort_order']));
        $value->save();

        return response()->json([
            'success' => true,
            'message' => 'Valor actualizado exitosamente',
            'data' => $value,
        ]);
    }

    /**
     * Delete an attribute value
     */
    public function deleteValue(string $companyId, string $attributeId, string $valueId)
    {
        // Verify attribute belongs to company
        Attribute::where('company_id', $companyId)->findOrFail($attributeId);

        $value = AttributeValue::where('attribute_id', $attributeId)->findOrFail($valueId);
        $value->delete();

        return response()->json([
            'success' => true,
            'message' => 'Valor eliminado exitosamente',
        ]);
    }
}
