<?php
namespace App\Http\Controllers\Api\V1\SuperAdmin;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    public function index(): JsonResponse { return response()->json(['data' => []]); }
    public function update(): JsonResponse { return response()->json(['message' => 'Updated']); }
}
