<?php

namespace App\Services;

use App\Models\User;
use App\Models\Company;
use App\Models\Notification;
use App\Events\Notifications\NewSaleCreated;
use Illuminate\Support\Str;

class NotificationService
{
    /**
     * Send a new sale notification to company admins
     */
    public function notifyNewSale(array $saleData, Company $company): void
    {
        // Get all admin users for this company
        $adminUsers = $company->users()
            ->wherePivot('role', 'admin')
            ->orWherePivot('role', 'owner')
            ->get();

        foreach ($adminUsers as $user) {
            $notification = $this->createNotification(
                user: $user,
                company: $company,
                type: 'new_sale',
                title: 'Nueva venta registrada',
                message: sprintf(
                    'Se registró una venta de %s por un total de S/ %.2f',
                    $saleData['client_name'] ?? 'Cliente',
                    $saleData['total'] ?? 0
                ),
                data: $saleData,
                icon: '🛒',
                action_url: '/sales/' . ($saleData['id'] ?? '')
            );

            // Broadcast the notification
            broadcast(new NewSaleCreated($notification, $user))->toOthers();
        }
    }

    /**
     * Send a low stock alert notification
     */
    public function notifyLowStock(array $productData, Company $company): void
    {
        $adminUsers = $company->users()
            ->wherePivot('role', 'admin')
            ->orWherePivot('role', 'owner')
            ->get();

        foreach ($adminUsers as $user) {
            $notification = $this->createNotification(
                user: $user,
                company: $company,
                type: 'low_stock',
                title: 'Alerta de stock bajo',
                message: sprintf(
                    'El producto "%s" tiene stock bajo (%d unidades)',
                    $productData['name'] ?? 'Producto',
                    $productData['stock'] ?? 0
                ),
                data: $productData,
                icon: '⚠️',
                action_url: '/inventory/products/' . ($productData['id'] ?? '')
            );

            broadcast(new NewSaleCreated($notification, $user))->toOthers();
        }
    }

    /**
     * Send a new online order notification
     */
    public function notifyNewOnlineOrder(array $orderData, Company $company): void
    {
        $adminUsers = $company->users()
            ->wherePivot('role', 'admin')
            ->orWherePivot('role', 'owner')
            ->get();

        foreach ($adminUsers as $user) {
            $notification = $this->createNotification(
                user: $user,
                company: $company,
                type: 'new_online_order',
                title: '🎉 Nuevo pedido online',
                message: sprintf(
                    'Pedido #%s por S/ %.2f',
                    $orderData['order_number'] ?? '',
                    $orderData['total'] ?? 0
                ),
                data: $orderData,
                icon: '🛍️',
                action_url: '/virtual-store/orders/' . ($orderData['id'] ?? '')
            );

            broadcast(new NewSaleCreated($notification, $user))->toOthers();
        }
    }

    /**
     * Send SUNAT response notification (success or error)
     */
    public function notifySunatResponse(array $invoiceData, Company $company, bool $success = true): void
    {
        $adminUsers = $company->users()
            ->wherePivot('role', 'admin')
            ->orWherePivot('role', 'owner')
            ->get();

        foreach ($adminUsers as $user) {
            $notification = $this->createNotification(
                user: $user,
                company: $company,
                type: $success ? 'sunat_success' : 'sunat_error',
                title: $success ? 'Comprobante aceptado por SUNAT' : 'Error en SUNAT',
                message: $success 
                    ? sprintf('El comprobante %s fue aceptado', $invoiceData['series_number'] ?? '')
                    : sprintf('Error al enviar %s a SUNAT', $invoiceData['series_number'] ?? ''),
                data: $invoiceData,
                icon: $success ? '✅' : '❌',
                action_url: '/billing/invoices/' . ($invoiceData['id'] ?? '')
            );

            broadcast(new NewSaleCreated($notification, $user))->toOthers();
        }
    }

    /**
     * Send a payment received notification
     */
    public function notifyPaymentReceived(array $paymentData, Company $company): void
    {
        $adminUsers = $company->users()
            ->wherePivot('role', 'admin')
            ->orWherePivot('role', 'owner')
            ->get();

        foreach ($adminUsers as $user) {
            $notification = $this->createNotification(
                user: $user,
                company: $company,
                type: 'payment_received',
                title: 'Pago recibido',
                message: sprintf(
                    'Se recibió un pago de S/ %.2f de %s',
                    $paymentData['amount'] ?? 0,
                    $paymentData['client_name'] ?? 'Cliente'
                ),
                data: $paymentData,
                icon: '💰',
                action_url: '/accounting/payments/' . ($paymentData['id'] ?? '')
            );

            broadcast(new NewSaleCreated($notification, $user))->toOthers();
        }
    }

    /**
     * Create a notification in the database
     */
    private function createNotification(
        User $user,
        Company $company,
        string $type,
        string $title,
        string $message,
        array $data = [],
        string $icon = '🔔',
        ?string $action_url = null
    ): Notification {
        return Notification::create([
            'id' => Str::uuid(),
            'type' => 'App\\Notifications\\' . Str::studly($type),
            'notifiable_type' => get_class($user),
            'notifiable_id' => $user->id,
            'company_id' => $company->id,
            'data' => [
                'title' => $title,
                'message' => $message,
                'icon' => $icon,
                'action_url' => $action_url,
                ...$data,
            ],
        ]);
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead(User $user, ?Company $company = null): int
    {
        return Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->when($company, function ($query) use ($company) {
                return $query->where('company_id', $company->id);
            })
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * Get unread count for a user
     */
    public function getUnreadCount(User $user, ?Company $company = null): int
    {
        return Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->when($company, function ($query) use ($company) {
                return $query->where('company_id', $company->id);
            })
            ->whereNull('read_at')
            ->count();
    }
}
