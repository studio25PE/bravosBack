<?php
namespace App\Http\Controllers\Api\V1\SuperAdmin;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AuditLogController extends Controller
{
    public function index(): JsonResponse { return response()->json(['data' => []]); }
}
