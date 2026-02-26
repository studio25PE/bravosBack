<?php
namespace App\Http\Controllers\Api\V1\SuperAdmin;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class CompanyManagementController extends Controller
{
    public function index(): JsonResponse { return response()->json(['data' => []]); }
    public function show(string $id): JsonResponse { return response()->json(['data' => null]); }
    public function store(): JsonResponse { return response()->json(['message' => 'Created'], 201); }
    public function update(string $id): JsonResponse { return response()->json(['message' => 'Updated']); }
    public function destroy(string $id): JsonResponse { return response()->json(['message' => 'Deleted']); }
    public function toggleStatus(string $id): JsonResponse { return response()->json(['message' => 'Toggled']); }
}
