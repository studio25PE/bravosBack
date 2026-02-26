<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Company;
use App\Services\NotificationService;

class NotificationsDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $notificationService = app(NotificationService::class);
        
        // Get demo user
        $user = User::where('email', 'demo@bravos.pe')->first();
        
        if (!$user) {
            $this->command->error('Demo user not found!');
            return;
        }

        $company = $user->currentCompany;
        
        if (!$company) {
            $this->command->error('Demo company not found!');
            return;
        }

        $this->command->info("Creating 20 demo notifications for {$user->email}...");

        // 1-5: Notificaciones de Nuevas Ventas
        $notificationService->notifyNewSale([
            'id' => 'SALE-001',
            'client_name' => 'María García López',
            'total' => 450.50,
            'items_count' => 5,
            'payment_method' => 'Efectivo',
        ], $company);

        sleep(1);

        $notificationService->notifyNewSale([
            'id' => 'SALE-002',
            'client_name' => 'Carlos Mendoza',
            'total' => 1250.00,
            'items_count' => 12,
            'payment_method' => 'Tarjeta',
        ], $company);

        sleep(1);

        $notificationService->notifyNewSale([
            'id' => 'SALE-003',
            'client_name' => 'Ana Rodríguez',
            'total' => 89.90,
            'items_count' => 2,
            'payment_method' => 'Transferencia',
        ], $company);

        sleep(1);

        $notificationService->notifyNewSale([
            'id' => 'SALE-004',
            'client_name' => 'José Pérez',
            'total' => 3400.00,
            'items_count' => 25,
            'payment_method' => 'Crédito',
        ], $company);

        sleep(1);

        $notificationService->notifyNewSale([
            'id' => 'SALE-005',
            'client_name' => 'Laura Martínez',
            'total' => 670.25,
            'items_count' => 8,
            'payment_method' => 'Efectivo',
        ], $company);

        sleep(1);

        // 6-9: Notificaciones de Stock Bajo
        $notificationService->notifyLowStock([
            'id' => 'PROD-101',
            'name' => 'Laptop HP Pavilion 15"',
            'stock' => 3,
            'min_stock' => 10,
        ], $company);

        sleep(1);

        $notificationService->notifyLowStock([
            'id' => 'PROD-102',
            'name' => 'Mouse Logitech MX Master',
            'stock' => 5,
            'min_stock' => 15,
        ], $company);

        sleep(1);

        $notificationService->notifyLowStock([
            'id' => 'PROD-103',
            'name' => 'Teclado Mecánico RGB',
            'stock' => 2,
            'min_stock' => 8,
        ], $company);

        sleep(1);

        $notificationService->notifyLowStock([
            'id' => 'PROD-104',
            'name' => 'Monitor Samsung 27" 4K',
            'stock' => 1,
            'min_stock' => 5,
        ], $company);

        sleep(1);

        // 10-13: Notificaciones de Pedidos Online
        $notificationService->notifyNewOnlineOrder([
            'id' => 'ORD-501',
            'order_number' => 'WEB-2024-0001',
            'total' => 899.00,
            'customer_name' => 'Roberto Sánchez',
            'items' => 4,
        ], $company);

        sleep(1);

        $notificationService->notifyNewOnlineOrder([
            'id' => 'ORD-502',
            'order_number' => 'WEB-2024-0002',
            'total' => 1550.50,
            'customer_name' => 'Patricia Flores',
            'items' => 7,
        ], $company);

        sleep(1);

        $notificationService->notifyNewOnlineOrder([
            'id' => 'ORD-503',
            'order_number' => 'WEB-2024-0003',
            'total' => 345.00,
            'customer_name' => 'Miguel Torres',
            'items' => 3,
        ], $company);

        sleep(1);

        $notificationService->notifyNewOnlineOrder([
            'id' => 'ORD-504',
            'order_number' => 'WEB-2024-0004',
            'total' => 2100.00,
            'customer_name' => 'Sofía Ramírez',
            'items' => 15,
        ], $company);

        sleep(1);

        // 14-16: Notificaciones de SUNAT (Éxito)
        $notificationService->notifySunatResponse([
            'id' => 'INV-701',
            'series_number' => 'F001-00125',
            'sunat_status' => 'ACEPTADO',
            'client' => 'Comercial Los Andes SAC',
        ], $company, true);

        sleep(1);

        $notificationService->notifySunatResponse([
            'id' => 'INV-702',
            'series_number' => 'B001-00890',
            'sunat_status' => 'ACEPTADO',
            'client' => 'Distribuidora Norte EIRL',
        ], $company, true);

        sleep(1);

        $notificationService->notifySunatResponse([
            'id' => 'INV-703',
            'series_number' => 'F001-00126',
            'sunat_status' => 'ACEPTADO',
            'client' => 'Inversiones Del Sur SA',
        ], $company, true);

        sleep(1);

        // 17-18: Notificaciones de SUNAT (Error)
        $notificationService->notifySunatResponse([
            'id' => 'INV-704',
            'series_number' => 'F001-00127',
            'sunat_status' => 'RECHAZADO',
            'error' => 'RUC no válido',
        ], $company, false);

        sleep(1);

        $notificationService->notifySunatResponse([
            'id' => 'INV-705',
            'series_number' => 'B001-00891',
            'sunat_status' => 'ERROR',
            'error' => 'Servicio no disponible',
        ], $company, false);

        sleep(1);

        // 19-20: Notificaciones de Pagos Recibidos
        $notificationService->notifyPaymentReceived([
            'id' => 'PAY-301',
            'amount' => 1500.00,
            'client_name' => 'Empresa Constructora ABC',
            'method' => 'Transferencia bancaria',
            'invoice' => 'F001-00120',
        ], $company);

        sleep(1);

        $notificationService->notifyPaymentReceived([
            'id' => 'PAY-302',
            'amount' => 750.50,
            'client_name' => 'Restaurant El Buen Sabor',
            'method' => 'Depósito bancario',
            'invoice' => 'B001-00885',
        ], $company);

        $this->command->info("✅ 20 demo notifications created successfully!");
    }
}
