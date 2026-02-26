<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    /**
     * Get all notifications for the authenticated user
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $company = $user->currentCompany;

        $notifications = Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->when($company, function ($query) use ($company) {
                return $query->where(function($q) use ($company) {
                    $q->where('company_id', $company->id)
                      ->orWhereNull('company_id');
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($notifications);
    }

    /**
     * Get unread notifications count
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user();
        $company = $user->currentCompany;

        $count = Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->when($company, function ($query) use ($company) {
                return $query->where(function($q) use ($company) {
                    $q->where('company_id', $company->id)
                      ->orWhereNull('company_id');
                });
            })
            ->whereNull('read_at')
            ->count();

        return response()->json(['count' => $count]);
    }

    /**
     * Get unread notifications
     */
    public function unread(Request $request): JsonResponse
    {
        $user = $request->user();
        $company = $user->currentCompany;

        $notifications = Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->when($company, function ($query) use ($company) {
                return $query->where(function($q) use ($company) {
                    $q->where('company_id', $company->id)
                      ->orWhereNull('company_id');
                });
            })
            ->whereNull('read_at')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return response()->json(['data' => $notifications]);
    }

    /**
     * Mark a notification as read
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $user = $request->user();

        $notification = Notification::where('id', $id)
            ->where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->firstOrFail();

        $notification->markAsRead();

        return response()->json([
            'message' => 'Notificación marcada como leída',
            'data' => $notification
        ]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $company = $user->currentCompany;

        $updated = Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->when($company, function ($query) use ($company) {
                return $query->where(function($q) use ($company) {
                    $q->where('company_id', $company->id)
                      ->orWhereNull('company_id');
                });
            })
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'message' => 'Todas las notificaciones marcadas como leídas',
            'count' => $updated
        ]);
    }

    /**
     * Delete a notification
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = $request->user();

        $notification = Notification::where('id', $id)
            ->where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->firstOrFail();

        $notification->delete();

        return response()->json([
            'message' => 'Notificación eliminada'
        ]);
    }

    /**
     * Delete all read notifications
     */
    public function clearRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $company = $user->currentCompany;

        $deleted = Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->when($company, function ($query) use ($company) {
                return $query->where('company_id', $company->id);
            })
            ->whereNotNull('read_at')
            ->delete();

        return response()->json([
            'message' => 'Notificaciones leídas eliminadas',
            'count' => $deleted
        ]);
    }
}
