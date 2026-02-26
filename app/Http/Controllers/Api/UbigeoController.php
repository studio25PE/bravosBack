<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Province;
use App\Models\District;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UbigeoController extends Controller
{
    /**
     * Get all departments.
     */
    public function departments(): JsonResponse
    {
        $departments = Department::active()
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'data' => $departments
        ]);
    }

    /**
     * Get provinces by department.
     */
    public function provinces(Request $request): JsonResponse
    {
        $request->validate([
            'department_id' => 'required|string|size:2|exists:departments,id'
        ]);

        $provinces = Province::active()
            ->byDepartment($request->department_id)
            ->orderBy('name')
            ->get(['id', 'department_id', 'name']);

        return response()->json([
            'data' => $provinces
        ]);
    }

    /**
     * Get districts by province.
     */
    public function districts(Request $request): JsonResponse
    {
        $request->validate([
            'province_id' => 'required|string|size:4|exists:provinces,id'
        ]);

        $districts = District::active()
            ->byProvince($request->province_id)
            ->orderBy('name')
            ->get(['id', 'province_id', 'department_id', 'name']);

        return response()->json([
            'data' => $districts
        ]);
    }

    /**
     * Get a specific ubigeo with full details.
     */
    public function show(string $ubigeo): JsonResponse
    {
        $district = District::with(['province', 'department'])
            ->find($ubigeo);

        if (!$district) {
            return response()->json([
                'message' => 'Ubigeo not found'
            ], 404);
        }

        return response()->json([
            'data' => [
                'ubigeo' => $district->id,
                'department_id' => $district->department_id,
                'department_name' => $district->department->name,
                'province_id' => $district->province_id,
                'province_name' => $district->province->name,
                'district_id' => $district->id,
                'district_name' => $district->name,
                'full_location' => $district->full_location,
            ]
        ]);
    }

    /**
     * Search districts by name.
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2|max:100'
        ]);

        $districts = District::with(['province', 'department'])
            ->active()
            ->search($request->q)
            ->limit(20)
            ->get()
            ->map(function ($district) {
                return [
                    'ubigeo' => $district->id,
                    'department_id' => $district->department_id,
                    'department_name' => $district->department->name,
                    'province_id' => $district->province_id,
                    'province_name' => $district->province->name,
                    'district_id' => $district->id,
                    'district_name' => $district->name,
                    'full_location' => $district->full_location,
                ];
            });

        return response()->json([
            'data' => $districts
        ]);
    }

    /**
     * Get all ubigeo data in a hierarchical structure (cached).
     */
    public function all(): JsonResponse
    {
        $data = cache()->remember('ubigeo_all', 86400, function () {
            return Department::with(['provinces.districts'])
                ->active()
                ->orderBy('name')
                ->get()
                ->map(function ($department) {
                    return [
                        'id' => $department->id,
                        'name' => $department->name,
                        'provinces' => $department->provinces->map(function ($province) {
                            return [
                                'id' => $province->id,
                                'name' => $province->name,
                                'districts' => $province->districts->map(function ($district) {
                                    return [
                                        'id' => $district->id,
                                        'name' => $district->name,
                                    ];
                                }),
                            ];
                        }),
                    ];
                });
        });

        return response()->json([
            'data' => $data
        ]);
    }
}
