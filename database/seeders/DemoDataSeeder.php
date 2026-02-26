<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Company;
use App\Models\User;
use App\Models\Brand;
use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\Product;
use App\Models\Category;
use App\Models\Warehouse;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\CashRegister;
use App\Models\PosSession;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    private $paymentMethods = ['cash', 'card', 'transfer', 'yape', 'credit'];
    private $paymentWeights = [40, 25, 15, 15, 5]; // Probability weights

    public function run()
    {
        $this->command->info('Starting Demo Data Seeder for demo@bravos.pe...');

        // 1. Create or Get Demo User
        $user = User::where('email', 'demo@bravos.pe')->first();
        if (!$user) {
            $user = User::create([
                'name' => 'Usuario Demo',
                'email' => 'demo@bravos.pe',
                'password' => Hash::make('demo123'),
                'email_verified_at' => now(),
            ]);
            $this->command->info('Demo user created: demo@bravos.pe');
        }
        
        // 2. Create or Get Demo Company
        $company = Company::where('owner_id', $user->id)->first();
        if (!$company) {
            $company = Company::create([
                'owner_id' => $user->id,
                'name' => 'Comercial Bravos S.A.C.',
                'trade_name' => 'Bravos Store',
                'ruc' => '20605432198',
                'email' => 'ventas@bravos.pe',
                'phone' => '01-4567890',
                'is_active' => true,
                'address' => 'Av. Javier Prado Este 4567',
                'department' => 'Lima',
                'province' => 'Lima',
                'district' => 'San Isidro',
                'ubigeo' => '150131',
            ]);
            
            // Link user to company
            $user->companies()->attach($company->id, ['role' => 'admin']);
            $user->current_company_id = $company->id;
            $user->save();
            
            $this->command->info('Demo company created: Comercial Bravos S.A.C.');
        }

        // 3. CLEAN existing data for this company
        $this->cleanExistingData($company);

        // 4. Create Warehouse
        $warehouse = Warehouse::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Almacén Principal'],
            [
                'code' => 'ALM-001',
                'address' => 'Av. Javier Prado Este 4567',
                'is_default' => true,
                'is_active' => true,
            ]
        );

        // 5. Create Cash Register for POS
        $cashRegister = CashRegister::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Caja Principal'],
            [
                'code' => 'CAJA-001',
                'is_active' => true,
            ]
        );

        // 6. Seed Categories
        $categories = $this->seedCategories($company);
        
        // 7. Seed Brands
        $this->seedBrands($company);

        // 8. Seed Products
        $products = $this->seedProducts($company, $warehouse, $categories);

        // 8. Seed Clients
        $clients = $this->seedClients($company);

        // 9. Seed Sales AND Invoices (last 6 months of data)
        $this->seedSalesAndInvoices($company, $user, $clients, $products, $warehouse, $cashRegister);

        $this->command->info('Demo data seeding completed successfully!');
    }

    private function cleanExistingData($company)
    {
        $this->command->info('Cleaning existing data for company: ' . $company->name);

        // Delete sale items and sales
        $saleIds = Sale::where('company_id', $company->id)->pluck('id');
        if ($saleIds->count() > 0) {
            SaleItem::whereIn('sale_id', $saleIds)->delete();
            Sale::where('company_id', $company->id)->forceDelete();
            $this->command->info('  - Sales deleted: ' . $saleIds->count());
        }

        // Delete invoice items and invoices
        $invoiceIds = Invoice::where('company_id', $company->id)->pluck('id');
        if ($invoiceIds->count() > 0) {
            InvoiceItem::whereIn('invoice_id', $invoiceIds)->delete();
            Invoice::where('company_id', $company->id)->forceDelete();
            $this->command->info('  - Invoices deleted: ' . $invoiceIds->count());
        }

        // Delete stock and stock movements
        $productIds = Product::withTrashed()->where('company_id', $company->id)->pluck('id');
        if ($productIds->count() > 0) {
            Stock::whereIn('product_id', $productIds)->delete();
            StockMovement::whereIn('product_id', $productIds)->delete();
            $this->command->info('  - Stock records deleted for ' . $productIds->count() . ' products');
        }

        // Delete products (force delete to bypass soft deletes)
        Product::withTrashed()->where('company_id', $company->id)->forceDelete();
        $this->command->info('  - Products deleted');

        // Delete categories (force delete to bypass soft deletes)
        Category::withTrashed()->where('company_id', $company->id)->forceDelete();
        $this->command->info('  - Categories deleted');

        // Delete brands
        Brand::where('company_id', $company->id)->delete();
        $this->command->info('  - Brands deleted');

        // Delete clients (force delete to bypass soft deletes)
        $clientIds = Client::withTrashed()->where('company_id', $company->id)->pluck('id');
        Client::withTrashed()->where('company_id', $company->id)->forceDelete();
        $this->command->info('  - Clients deleted: ' . $clientIds->count());

        // Delete client categories
        ClientCategory::where('company_id', $company->id)->forceDelete();
        $this->command->info('  - Client categories deleted');

        $this->command->info('Existing data cleaned successfully!');
    }

    private function seedCategories($company): array
    {
        $categoriesData = [
            'Frutas y Verduras',
            'Carnes y Aves',
            'Bebidas',
            'Abarrotes',
            'Electrohogar',
            'Tecnología',
            'Dormitorio',
            'Juguetería',
        ];

        $categories = [];
        foreach ($categoriesData as $name) {
            $category = Category::withTrashed()->firstOrCreate(
                ['company_id' => $company->id, 'slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'is_active' => true,
                ]
            );
            if ($category->trashed()) {
                $category->restore();
            }
            $categories[$name] = $category;
        }
        
        $this->command->info('Categories seeded: ' . count($categories));
        return $categories;
    }

    private function seedBrands($company)
    {
        $brands = [
            ['name' => 'Gloria', 'slug' => 'gloria'],
            ['name' => 'Nestlé', 'slug' => 'nestle'],
            ['name' => 'Alicorp', 'slug' => 'alicorp'],
            ['name' => 'Coca Cola', 'slug' => 'coca-cola'],
            ['name' => 'San Fernando', 'slug' => 'san-fernando'],
            ['name' => 'Samsung', 'slug' => 'samsung'],
            ['name' => 'LG', 'slug' => 'lg'],
            ['name' => 'Apple', 'slug' => 'apple'],
            ['name' => 'Oster', 'slug' => 'oster'],
            ['name' => 'HP', 'slug' => 'hp'],
            ['name' => 'Lenovo', 'slug' => 'lenovo'],
            ['name' => 'Epson', 'slug' => 'epson'],
            ['name' => 'Paraíso', 'slug' => 'paraiso'],
        ];

        foreach ($brands as $brandData) {
            Brand::firstOrCreate(
                ['company_id' => $company->id, 'slug' => $brandData['slug']],
                ['name' => $brandData['name'], 'is_active' => true]
            );
        }
        
        $this->command->info('Brands seeded: ' . count($brands));
    }

    private function seedProducts($company, $warehouse, $categories): array
    {
        $productsData = [
            // Frutas y Verduras
            'Frutas y Verduras' => [
                ['name' => 'Tomate Italiano x kg', 'price' => 7.29, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/165228-144-144?v=636415350885670000&width=144&height=144&aspect=true', 'unit' => 'kg'],
                ['name' => 'Papa Amarilla Tumbay Procesada x kg', 'price' => 8.99, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/165226-144-144?v=636415350874670000&width=144&height=144&aspect=true', 'unit' => 'kg'],
                ['name' => 'Palta Fuerte Verde x kg', 'price' => 10.99, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/526196-144-144?v=637817098886800000&width=144&height=144&aspect=true', 'unit' => 'kg'],
                ['name' => 'Plátano de Seda Tipo Exportación en Bolsa x kg', 'price' => 6.49, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/661136-144-144?v=638313467449870000&width=144&height=144&aspect=true', 'unit' => 'kg'],
            ],
            // Carnes y Aves
            'Carnes y Aves' => [
                ['name' => 'Filete de Pechuga de Pollo x kg', 'price' => 25.40, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/535986-144-144?v=637847130423530000&width=144&height=144&aspect=true', 'unit' => 'kg'],
                ['name' => 'Huevos Clásicos Pardos La Calera 30un', 'price' => 20.00, 'image' => 'https://wongio.vtexassets.com/arquivos/BODUM-TAG.png', 'unit' => 'un'],
                ['name' => 'Pechuga Especial de Pollo x kg', 'price' => 17.50, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/535984-144-144?v=637847128615630000&width=144&height=144&aspect=true', 'unit' => 'kg'],
                ['name' => 'Huevos Pardos Wong Bandeja 15 Unid', 'price' => 8.90, 'image' => 'https://wongio.vtexassets.com/arquivos/BODUM-TAG.png', 'unit' => 'un'],
            ],
            // Bebidas
            'Bebidas' => [
                ['name' => 'Agua Sin Gas Mineral San Mateo Bidón 7L', 'price' => 7.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/353212-144-144?v=637219031564630000&width=144&height=144&aspect=true', 'unit' => 'un'],
                ['name' => 'Agua Con Gas Mineral San Mateo Pack 6 Unid 600ml', 'price' => 9.20, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/538389-144-144?v=637859220054630000&width=144&height=144&aspect=true', 'unit' => 'un'],
                ['name' => 'Sixpack Gaseosa Coca Cola Sin Azúcar Botella 300ml', 'price' => 8.70, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/753543-144-144?v=638745147721730000&width=144&height=144&aspect=true', 'unit' => 'pack'],
                ['name' => 'Agua Sin Gas Mineral San Mateo Pack 6 Unid 600ml', 'price' => 9.20, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/538388-144-144?v=637859220051500000&width=144&height=144&aspect=true', 'unit' => 'un'],
            ],
            // Abarrotes
            'Abarrotes' => [
                ['name' => 'Sixpack x3 Galletas Rellenas Oreo Original 36g', 'price' => 14.30, 'image' => 'https://wongfood.vtexassets.com/arquivos/ids/767412-144-144?v=638811777702670000&width=144&height=144&aspect=true', 'unit' => 'pack'],
                ['name' => 'Pack x3 Sixpack Galletas ChokoSoda 36g', 'price' => 18.30, 'image' => 'https://wongfood.vtexassets.com/arquivos/ids/708446-144-144?v=638515101648170000&width=144&height=144&aspect=true', 'unit' => 'un'],
                ['name' => 'Arroz Extra Costeño 5kg', 'price' => 20.90, 'image' => 'https://wongio.vtexassets.com/arquivos/BODUM-TAG.png', 'unit' => 'un'],
                ['name' => 'Aceite Vegetal Primor Premium Botella 900ml', 'price' => 11.20, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/762719-144-144?v=638796549846870000&width=144&height=144&aspect=true', 'unit' => 'un'],
            ],
            // Electrohogar
            'Electrohogar' => [
                ['name' => 'Refrigerador Side by Side LG 509L Plateada', 'price' => 2199.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/759429-144-144?v=638781003635200000', 'unit' => 'un'],
                ['name' => 'Refrigeradora LG Multi Air Flow 215L', 'price' => 1199.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/780785-144-144?v=638890620489800000', 'unit' => 'un'],
                ['name' => 'Lavadora Carga Superior LG 17 Kg Gris', 'price' => 1359.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/801482-144-144?v=638996781804970000', 'unit' => 'un'],
                ['name' => 'Oster Licuadora Osterizer 600W', 'price' => 229.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/165175-144-144?v=638176185242230000', 'unit' => 'un'],
                ['name' => 'Horno Eléctrico Imaco Rosticero 75L', 'price' => 549.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/728922-144-144?v=638645134878500000', 'unit' => 'un'],
                ['name' => 'Lavadora LG 13kg Smart Motion Blanco', 'price' => 1099.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/680835-144-144?v=638380416746800000', 'unit' => 'un'],
                ['name' => 'Horno Microondas LG 20L EasyClean Negro', 'price' => 329.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/673803-144-144?v=638351376568500000', 'unit' => 'un'],
                ['name' => 'Lavadora LG 19 Kg TurboDrum Negro Claro', 'price' => 1499.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/793668-144-144?v=638956498089500000', 'unit' => 'un'],
                ['name' => 'Refrigeradora Samsung TMF 341L', 'price' => 1549.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/698413-144-144?v=638479354216430000', 'unit' => 'un'],
                ['name' => 'Refrigeradora Indurama Ri-359I No Frost', 'price' => 899.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/727304-144-144?v=638633145696970000', 'unit' => 'un'],
                ['name' => 'Arrocera Oster DiamondForce 1.8Lt', 'price' => 109.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/789455-144-144?v=638930469868770000', 'unit' => 'un'],
                ['name' => 'Microondas Midea Practia 20Lts', 'price' => 199.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/758743-144-144?v=638778406976430000', 'unit' => 'un'],
                ['name' => 'Refrigeradora Samsung 234L All Around Cooling', 'price' => 1149.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/627559-144-144?v=638170873345330000', 'unit' => 'un'],
                ['name' => 'Ventilador 3 en 1 16" Nex 50W Negro', 'price' => 79.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/813643-144-144?v=639052152324200000', 'unit' => 'un'],
                ['name' => 'Microondas LG EasyClean Negro', 'price' => 419.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/712571-144-144?v=638548581703570000', 'unit' => 'un'],
            ],
            // Tecnología
            'Tecnología' => [
                ['name' => 'Tablet Lenovo Tab MediaTek 4GB 128GB 10.1"', 'price' => 519.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/791101-144-144?v=638941485864300000', 'unit' => 'un'],
                ['name' => 'Impresora Multifuncional HP Smart Tank 750', 'price' => 899.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/530350-144-144?v=637826508977900000', 'unit' => 'un'],
                ['name' => 'Tablet Lenovo Tab One 4GB 128GB 8.7"', 'price' => 419.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/789247-144-144?v=638925933679130000', 'unit' => 'un'],
                ['name' => 'Tablets Ideatab Lenovo 4GB|128GB + Folio + Lápiz', 'price' => 629.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/801264-144-144?v=638992677974670000', 'unit' => 'un'],
                ['name' => 'Epson Impresora Multifuncional L3250', 'price' => 769.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/751922-144-144?v=638739309752400000', 'unit' => 'un'],
                ['name' => 'Mochila Kuzler Ligera de Viaje', 'price' => 39.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/715434-144-144?v=638564134292930000', 'unit' => 'un'],
                ['name' => 'Notebook HP 15-FC0068LA 8Gb 512Gb Rosegold', 'price' => 1649.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/725686-144-144?v=638627097947230000', 'unit' => 'un'],
                ['name' => 'Tablet Redmi Pad 2 Pro 6GB+128GB Graphite', 'price' => 1099.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/803122-144-144?v=639003153797370000', 'unit' => 'un'],
                ['name' => 'Notebook HP CI5 8Gb 512GB 15.6"', 'price' => 1999.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/770379-144-144?v=638835537668030000', 'unit' => 'un'],
                ['name' => 'Impresora Ecotank Epson Multifuncional L6370', 'price' => 1599.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/789029-144-144?v=638923666080270000', 'unit' => 'un'],
                ['name' => 'Mouse Inalámbrico Nex Negro', 'price' => 9.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/759110-144-144?v=638779163639600000', 'unit' => 'un'],
                ['name' => 'Impresora Canon Inalámbrica G3170', 'price' => 699.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/695467-144-144?v=638466506587770000', 'unit' => 'un'],
                ['name' => 'Impresora HP Smart Tank 580', 'price' => 599.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/626615-144-144?v=638167659142670000', 'unit' => 'un'],
                ['name' => 'Impresora Multifuncional Brother DCPT230', 'price' => 549.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/744505-144-144?v=638701626830030000', 'unit' => 'un'],
                ['name' => 'HP Cartucho de Tinta 662XL Negro', 'price' => 115.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/172591-144-144?v=636440009144000000', 'unit' => 'un'],
            ],
            // Dormitorio
            'Dormitorio' => [
                ['name' => 'Toalla de Baño Blanco 100% Algodón 600g', 'price' => 39.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/607553-144-144?v=638083533653500000', 'unit' => 'un'],
                ['name' => 'Cama Per Paraíso 1.5 Plazas Acero', 'price' => 389.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/808997-144-144?v=639020974523600000', 'unit' => 'un'],
                ['name' => 'Dormitorio Per Paraíso 2 Plazas Acero', 'price' => 529.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/809002-144-144?v=639020974544030000', 'unit' => 'un'],
                ['name' => 'Krea Almohada Twin 65 x 50 cm Pack 2', 'price' => 26.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/418423-144-144?v=637510144302300000', 'unit' => 'un'],
                ['name' => 'Cama Per Paraíso 2 Plazas Acero + Almohadas', 'price' => 469.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/808998-144-144?v=639020974527830000', 'unit' => 'un'],
                ['name' => 'Colchón Paraíso Fantasía 1 Plaza', 'price' => 199.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/701562-144-144?v=638496525851000000', 'unit' => 'un'],
                ['name' => 'Toalla de Microfibra Extra Grande Surtido', 'price' => 49.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/725810-144-144?v=638627961747830000', 'unit' => 'un'],
                ['name' => 'Cama Per Paraíso 2 Plazas + Sofá Cama', 'price' => 489.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/809006-144-144?v=639020974562000000', 'unit' => 'un'],
                ['name' => 'Closet M+Design 8 Puertas 4 Cajones Tabaco', 'price' => 479.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/700591-144-144?v=638490803786900000', 'unit' => 'un'],
                ['name' => 'Dormitorio Per Paraíso 1.5 Plazas', 'price' => 449.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/809001-144-144?v=639020974539830000', 'unit' => 'un'],
                ['name' => 'Toalla de Baño Castle 100% Algodón 600g', 'price' => 39.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/607557-144-144?v=638083533665400000', 'unit' => 'un'],
                ['name' => 'Toalla Microfibra Deportiva 80x130cm', 'price' => 39.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/725809-144-144?v=638627961745630000', 'unit' => 'un'],
                ['name' => 'Toalla de Mano Blanco 100% Algodón 600g', 'price' => 12.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/607548-144-144?v=638083533629270000', 'unit' => 'un'],
                ['name' => 'Krea Juego de Sábanas 1.5 Plazas 144 Hilos', 'price' => 74.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/417548-144-144?v=637508150287230000', 'unit' => 'un'],
                ['name' => 'Forli Colchón Pocket Queen + 2 Almohadas', 'price' => 719.00, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/754630-144-144?v=638750865722300000', 'unit' => 'un'],
            ],
            // Juguetería
            'Juguetería' => [
                ['name' => 'The Elf On The Shelf Niño Ojos Azules', 'price' => 49.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/790579-144-144?v=638936302784000000', 'unit' => 'un'],
                ['name' => 'The Elf On The Shelf Niña Ojos Azules', 'price' => 49.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/790580-144-144?v=638936302787300000', 'unit' => 'un'],
                ['name' => 'Kit Elfo Polar Props', 'price' => 99.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/790582-144-144?v=638936302794330000', 'unit' => 'un'],
                ['name' => 'Figura Five Nights At Freddys 15cm', 'price' => 159.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/796631-144-144?v=638971835195670000', 'unit' => 'un'],
                ['name' => 'Bebes Amigos Sylvanian Sorpresa', 'price' => 29.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/793179-144-144?v=638953691319200000', 'unit' => 'un'],
                ['name' => 'Figura Jurassic World Mosasaurus', 'price' => 349.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/771862-144-144?v=638841478288630000', 'unit' => 'un'],
                ['name' => 'Figura Básica Five Nights At Freddys', 'price' => 59.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/796629-144-144?v=638971835186630000', 'unit' => 'un'],
                ['name' => 'Little Live Pets My Walking Penguin', 'price' => 99.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/732527-144-144?v=638654098407670000', 'unit' => 'un'],
                ['name' => 'Little Live Pets My Baby Monkey', 'price' => 109.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/732506-144-144?v=638654098336130000', 'unit' => 'un'],
                ['name' => 'Little Live Pets Cerdito', 'price' => 99.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/601662-144-144?v=638054375822930000', 'unit' => 'un'],
                ['name' => 'Muñeca Bratz Goin Out Doll', 'price' => 49.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/754859-144-144?v=638751514023700000', 'unit' => 'un'],
                ['name' => 'Juego de Mesa Lúdico Hitster', 'price' => 89.99, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/747129-144-144?v=638720625970400000', 'unit' => 'un'],
                ['name' => 'Peluche Llavero Five Nights at Freddys 10cm', 'price' => 39.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/796638-144-144?v=638971835219330000', 'unit' => 'un'],
                ['name' => 'Little Live Pets Tengo que ir Jirafa', 'price' => 89.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/790573-144-144?v=638936302763300000', 'unit' => 'un'],
                ['name' => 'Lego Technic Toyota Supra MK4 810pzs', 'price' => 209.90, 'image' => 'https://wongio.vtexassets.com/arquivos/ids/775024-144-144?v=638858002061100000', 'unit' => 'un'],
            ],
        ];

        $products = [];
        $productCount = 0;

        foreach ($productsData as $categoryName => $items) {
            $category = $categories[$categoryName] ?? null;

            foreach ($items as $item) {
                $price = $item['price'];
                $stockQty = rand(20, 100);

                // Check if product already exists (by name + company)
                $product = Product::withTrashed()
                    ->where('company_id', $company->id)
                    ->where('name', $item['name'])
                    ->first();

                if ($product) {
                    if ($product->trashed()) {
                        $product->restore();
                    }
                } else {
                    $maxRetries = 5;
                    $retry = 0;
                    while ($retry < $maxRetries) {
                        try {
                            $product = Product::create([
                                'company_id' => $company->id,
                                'category_id' => $category?->id,
                                'name' => $item['name'],
                                'code' => 'PROD-' . Str::upper(Str::random(8)),
                                'description' => 'Producto de demostración: ' . $item['name'],
                                'sale_price' => $price,
                                'purchase_price' => round($price * 0.7, 2),
                                'image' => $item['image'] ?? null,
                                'unit_name' => $item['unit'] === 'kg' ? 'KILOGRAMO' : 'UNIDAD',
                                'unit_code' => $item['unit'] === 'kg' ? 'KGM' : 'NIU',
                                'tax_type' => 'IGV',
                                'tax_percentage' => 18,
                                'min_stock' => 5,
                                'is_active' => true,
                            ]);
                            break;
                        } catch (\Illuminate\Database\QueryException $e) {
                            if (str_contains($e->getMessage(), 'Duplicate entry') && str_contains($e->getMessage(), 'code')) {
                                $retry++;
                                continue;
                            }
                            if (str_contains($e->getMessage(), 'Duplicate entry') && str_contains($e->getMessage(), 'name')) {
                                $product = Product::withTrashed()
                                    ->where('company_id', $company->id)
                                    ->where('name', $item['name'])
                                    ->first();
                                if ($product) break;
                            }
                            throw $e;
                        }
                    }
                }

                if ($product) {
                    // Create stock entry
                    Stock::firstOrCreate(
                        ['product_id' => $product->id, 'warehouse_id' => $warehouse->id],
                        ['quantity' => $stockQty]
                    );
                    $products[] = $product;
                    $productCount++;
                }
            }
        }
        
        $this->command->info('Products seeded: ' . $productCount);
        return $products;
    }

    private function seedClients($company): array
    {
        $category = ClientCategory::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'General'],
            ['is_active' => true]
        );
        
        ClientCategory::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Mayorista'],
            ['is_active' => true]
        );
        
        ClientCategory::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'VIP'],
            ['is_active' => true]
        );

        $clientsData = [
            // DNI clients (for Boletas)
            ['document_type' => 'DNI', 'document_number' => '45896321', 'name' => 'Juan Carlos Pérez López', 'email' => 'juan.perez@gmail.com', 'phone' => '999888777', 'address' => 'Av. Larco 123, Miraflores'],
            ['document_type' => 'DNI', 'document_number' => '10293847', 'name' => 'María Elena González Ruiz', 'email' => 'maria.gonzalez@gmail.com', 'phone' => '988777666', 'address' => 'Jr. De la Unión 456, Lima'],
            ['document_type' => 'DNI', 'document_number' => '76543210', 'name' => 'Carlos Alberto Rodríguez', 'email' => 'carlos.r@gmail.com', 'phone' => '977666555', 'address' => 'Calle Las Begonias 789, San Isidro'],
            ['document_type' => 'DNI', 'document_number' => '87654321', 'name' => 'Ana Lucía Mendoza', 'email' => 'ana.mendoza@gmail.com', 'phone' => '966555444', 'address' => 'Av. Benavides 1234, Surco'],
            ['document_type' => 'DNI', 'document_number' => '12345678', 'name' => 'Luis Fernando Torres', 'email' => 'luis.torres@gmail.com', 'phone' => '955444333', 'address' => 'Jr. Huallaga 567, Cercado'],
            ['document_type' => 'DNI', 'document_number' => '23456789', 'name' => 'Rosa María Vargas', 'email' => 'rosa.vargas@gmail.com', 'phone' => '944333222', 'address' => 'Av. Arequipa 890, Lince'],
            ['document_type' => 'DNI', 'document_number' => '34567890', 'name' => 'Pedro José Sánchez', 'email' => 'pedro.sanchez@gmail.com', 'phone' => '933222111', 'address' => 'Calle Los Olivos 123, SMP'],
            ['document_type' => 'DNI', 'document_number' => '45678901', 'name' => 'Carmen Rosa Flores', 'email' => 'carmen.flores@gmail.com', 'phone' => '922111000', 'address' => 'Av. Colonial 456, Callao'],
            
            // RUC clients (for Facturas)
            ['document_type' => 'RUC', 'document_number' => '20100070970', 'name' => 'Supermercados Peruanos S.A.', 'trade_name' => 'Plaza Vea', 'email' => 'compras@plazavea.pe', 'phone' => '012136000', 'address' => 'Av. Aviación 2405, San Borja'],
            ['document_type' => 'RUC', 'document_number' => '20601234567', 'name' => 'Distribuidora El Sol SAC', 'trade_name' => 'El Sol', 'email' => 'ventas@elsol.pe', 'phone' => '014567890', 'address' => 'Av. Argentina 1234, Callao'],
            ['document_type' => 'RUC', 'document_number' => '20501234568', 'name' => 'Comercial Norte EIRL', 'trade_name' => 'Norte', 'email' => 'contacto@norte.pe', 'phone' => '015678901', 'address' => 'Jr. Cusco 567, La Victoria'],
            ['document_type' => 'RUC', 'document_number' => '20401234569', 'name' => 'Inversiones Sur SAC', 'trade_name' => 'Sur', 'email' => 'info@sur.pe', 'phone' => '016789012', 'address' => 'Av. Grau 890, Barranco'],
            ['document_type' => 'RUC', 'document_number' => '20301234570', 'name' => 'Grupo Este SAC', 'trade_name' => 'Este', 'email' => 'ventas@este.pe', 'phone' => '017890123', 'address' => 'Calle Central 123, Ate'],
        ];

        $createdClients = [];
        foreach ($clientsData as $data) {
            $client = Client::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'document_number' => $data['document_number']
                ],
                array_merge($data, [
                    'client_category_id' => $category->id,
                    'is_active' => true,
                    'created_at' => now()->subDays(rand(30, 180)),
                ])
            );
            $createdClients[] = $client;
        }
        
        $this->command->info('Clients seeded: ' . count($createdClients));
        return $createdClients;
    }

    private function seedSalesAndInvoices($company, $user, $clients, $products, $warehouse, $cashRegister)
    {
        // Clear existing demo data to avoid duplicates
        $existingInvoices = Invoice::where('company_id', $company->id)->count();
        if ($existingInvoices > 100) {
            $this->command->warn('Demo data already exists. Skipping sales generation.');
            return;
        }

        // Series counters - get last used numbers
        $lastBoleta = Invoice::where('company_id', $company->id)
            ->where('series', 'B001')
            ->max('correlative') ?? 0;
        $lastFactura = Invoice::where('company_id', $company->id)
            ->where('series', 'F001')
            ->max('correlative') ?? 0;
            
        $boletaCorrelative = (int) $lastBoleta + 1;
        $facturaCorrelative = (int) $lastFactura + 1;

        // Generate sales for the last 6 months
        $totalSales = 0;
        
        for ($monthsAgo = 5; $monthsAgo >= 0; $monthsAgo--) {
            $monthDate = now()->subMonths($monthsAgo);
            $daysInMonth = $monthDate->daysInMonth;
            
            // More sales in recent months, less in older months
            $salesPerMonth = $monthsAgo === 0 ? rand(80, 120) : rand(40, 80);
            
            $this->command->info("Generating {$salesPerMonth} sales for " . $monthDate->format('F Y'));
            
            for ($i = 0; $i < $salesPerMonth; $i++) {
                // Random day in the month
                $day = rand(1, $daysInMonth);
                $hour = rand(8, 20); // Business hours
                $minute = rand(0, 59);
                
                $date = Carbon::create(
                    $monthDate->year,
                    $monthDate->month,
                    $day,
                    $hour,
                    $minute
                );
                
                // Don't generate future dates
                if ($date->isFuture()) {
                    $date = now()->subHours(rand(1, 12));
                }
                
                $client = $clients[array_rand($clients)];
                
                // Determine document type based on client
                $isRuc = strlen($client->document_number) === 11;
                $docType = $isRuc ? '01' : '03'; // 01=Factura, 03=Boleta
                
                $series = $docType === '01' ? 'F001' : 'B001';
                $correlative = $docType === '01' ? $facturaCorrelative++ : $boletaCorrelative++;
                
                // Random payment method with weights
                $paymentMethod = $this->getWeightedPaymentMethod();
                
                // Pick 1-6 random products per sale
                $numItems = rand(1, 6);
                $saleItemsData = [];
                $subtotal = 0;
                $taxTotal = 0;
                $total = 0;

                $selectedProducts = collect($products)->random(min($numItems, count($products)));
                
                foreach ($selectedProducts as $product) {
                    $qty = rand(1, 5);
                    $price = $product->sale_price;
                    
                    // Calculate with IGV (18%)
                    $itemSubtotal = round($price * $qty / 1.18, 2);
                    $itemTax = round($price * $qty - $itemSubtotal, 2);
                    $itemTotal = round($price * $qty, 2);

                    $saleItemsData[] = [
                        'product' => $product,
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'subtotal' => $itemSubtotal,
                        'tax_amount' => $itemTax,
                        'total' => $itemTotal
                    ];
                    
                    $subtotal += $itemSubtotal;
                    $taxTotal += $itemTax;
                    $total += $itemTotal;
                }

                // Random discount (10% of sales have discount)
                $discountAmount = 0;
                if (rand(1, 10) === 1) {
                    $discountAmount = round($total * rand(5, 15) / 100, 2);
                    $total -= $discountAmount;
                }

                try {
                    DB::transaction(function () use (
                        $company, $user, $client, $date, $subtotal, $taxTotal, $total,
                        $discountAmount, $saleItemsData, $docType, $series, $correlative,
                        $paymentMethod, $cashRegister, $warehouse
                    ) {
                        // Create Invoice
                        $invoice = Invoice::create([
                            'company_id' => $company->id,
                            'client_id' => $client->id,
                            'seller_id' => $user->id,
                            'document_type' => $docType,
                            'series' => $series,
                            'correlative' => str_pad($correlative, 8, '0', STR_PAD_LEFT),
                            'issue_date' => $date->format('Y-m-d'),
                            'due_date' => $date->format('Y-m-d'),
                            'currency' => 'PEN',
                            'exchange_rate' => 1.000,
                            'operation_type' => '0101',
                            'subtotal' => $subtotal,
                            'tax_igv' => $taxTotal,
                            'tax_isc' => 0,
                            'tax_other' => 0,
                            'total_discount' => $discountAmount,
                            'total' => $total,
                            'total_in_words' => $this->numberToWords($total),
                            'sunat_status' => 'accepted',
                            'payment_method' => $paymentMethod,
                            'notes' => null,
                            'sent_at' => $date,
                            'accepted_at' => $date,
                            'created_at' => $date,
                            'updated_at' => $date,
                        ]);

                        // Create Invoice Items
                        foreach ($saleItemsData as $item) {
                            InvoiceItem::create([
                                'invoice_id' => $invoice->id,
                                'product_id' => $item['product']->id,
                                'code' => $item['product']->code,
                                'description' => $item['product']->name,
                                'unit_code' => $item['product']->unit_code ?? 'NIU',
                                'unit_name' => $item['product']->unit_name ?? 'UNIDAD',
                                'quantity' => $item['quantity'],
                                'unit_price' => $item['unit_price'],
                                'discount_percentage' => 0,
                                'discount_amount' => 0,
                                'subtotal' => $item['subtotal'],
                                'tax_type' => 'IGV',
                                'tax_percentage' => 18,
                                'tax_amount' => $item['tax_amount'],
                                'total' => $item['total'],
                                'created_at' => $date,
                                'updated_at' => $date,
                            ]);
                        }

                        // Create POS Sale (50% of sales come from POS)
                        if (rand(1, 2) === 1) {
                            $sale = Sale::create([
                                'company_id' => $company->id,
                                'client_id' => $client->id,
                                'seller_id' => $user->id,
                                'invoice_id' => $invoice->id,
                                'pos_session_id' => null,
                                'document_type' => $docType === '01' ? 'FACTURA' : 'BOLETA',
                                'subtotal' => $subtotal,
                                'tax_amount' => $taxTotal,
                                'discount_amount' => $discountAmount,
                                'total' => $total,
                                'payment_method' => $paymentMethod,
                                'status' => 'completed',
                                'cash_received' => $paymentMethod === 'cash' ? $total + rand(0, 50) : $total,
                                'change_amount' => $paymentMethod === 'cash' ? rand(0, 50) : 0,
                                'created_at' => $date,
                                'updated_at' => $date,
                            ]);

                            foreach ($saleItemsData as $item) {
                                SaleItem::create([
                                    'sale_id' => $sale->id,
                                    'product_id' => $item['product']->id,
                                    'code' => $item['product']->code,
                                    'description' => $item['product']->name,
                                    'unit_code' => $item['product']->unit_code ?? 'NIU',
                                    'quantity' => $item['quantity'],
                                    'unit_price' => $item['unit_price'],
                                    'discount_percentage' => 0,
                                    'discount_amount' => 0,
                                    'subtotal' => $item['subtotal'],
                                    'tax_type' => 'IGV',
                                    'tax_percentage' => 18,
                                    'tax_amount' => $item['tax_amount'],
                                    'total' => $item['total'],
                                    'created_at' => $date,
                                    'updated_at' => $date,
                                ]);
                            }
                        }
                    });
                    
                    $totalSales++;
                } catch (\Exception $e) {
                    $this->command->warn("Error creating sale: " . $e->getMessage());
                }
            }
        }
        
        $this->command->info("Total sales and invoices created: {$totalSales}");
    }

    private function getWeightedPaymentMethod(): string
    {
        $totalWeight = array_sum($this->paymentWeights);
        $random = rand(1, $totalWeight);
        
        $currentWeight = 0;
        foreach ($this->paymentMethods as $index => $method) {
            $currentWeight += $this->paymentWeights[$index];
            if ($random <= $currentWeight) {
                return $method;
            }
        }
        
        return 'cash';
    }

    private function numberToWords($number): string
    {
        $intPart = (int) $number;
        $decPart = round(($number - $intPart) * 100);
        
        return "SON: " . strtoupper($this->convertNumber($intPart)) . " CON {$decPart}/100 SOLES";
    }

    private function convertNumber($number): string
    {
        $units = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve'];
        $tens = ['', 'diez', 'veinte', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
        $teens = ['diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve'];
        $hundreds = ['', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos', 'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];

        if ($number == 0) return 'cero';
        if ($number == 100) return 'cien';
        if ($number < 10) return $units[$number];
        if ($number < 20) return $teens[$number - 10];
        if ($number < 100) {
            $t = (int)($number / 10);
            $u = $number % 10;
            return $tens[$t] . ($u ? ' y ' . $units[$u] : '');
        }
        if ($number < 1000) {
            $h = (int)($number / 100);
            $rest = $number % 100;
            return $hundreds[$h] . ($rest ? ' ' . $this->convertNumber($rest) : '');
        }
        if ($number < 1000000) {
            $thousands = (int)($number / 1000);
            $rest = $number % 1000;
            $prefix = $thousands == 1 ? 'mil' : $this->convertNumber($thousands) . ' mil';
            return $prefix . ($rest ? ' ' . $this->convertNumber($rest) : '');
        }
        
        return (string) $number;
    }
}
