<?php
namespace App\Http\Controllers\Api\V1\SuperAdmin;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AnalyticsController extends Controller
{
    public function overview(): JsonResponse { return response()->json(['data' => []]); }
    public function revenue(): JsonResponse { return response()->json(['data' => []]); }
    public function growth(): JsonResponse { return response()->json(['data' => []]); }
    public function usage(): JsonResponse { return response()->json(['data' => []]); }
}
