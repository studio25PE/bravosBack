<?php

namespace App\Notifications;

use App\Models\Sale;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Messages\BroadcastMessage;

class NewSaleNotification extends Notification implements ShouldBroadcast
{
    // use Queueable; // Comentado para envío síncrono en local

    public $sale;

    public function __construct(Sale $sale)
    {
        $this->sale = $sale;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['database', 'broadcast'];
    }

    /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast($notifiable): BroadcastMessage
    {
        return new BroadcastMessage([
            'data' => $this->toArray($notifiable),
            'read_at' => null,
            'created_at' => now(),
        ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        $paymentMethod = $this->getPaymentMethodLabel($this->sale->payment_method);
        $currency = $this->sale->currency ?? 'S/';
        $total = number_format($this->sale->total, 2);

        return [
            'icon' => 'CurrencyDollarIcon',
            'color' => 'text-emerald-500',
            'title' => 'Nueva Venta Registrada',
            'message' => "Nueva Venta de {$currency} {$total} con {$paymentMethod}",
            'action_url' => '/sales/' . $this->sale->id,
            'sale_id' => $this->sale->id,
            'amount' => $this->sale->total,
            'client_name' => $this->sale->client->name ?? 'Cliente General',
            'created_at' => $this->sale->created_at,
            'type' => 'sale_created',
            'payment_method' => $paymentMethod
        ];
    }

    private function getPaymentMethodLabel($method)
    {
        return match($method) {
            'cash' => 'Efectivo',
            'card' => 'Tarjeta',
            'transfer' => 'Transferencia',
            'yape_plin' => 'Yape/Plin',
            'credit' => 'Crédito',
            'mixed' => 'Pago Mixto',
            default => 'Otro'
        };
    }
}
