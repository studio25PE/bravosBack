<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\Product;
use App\Models\Company;
use App\Models\Stock;
use App\Models\Warehouse;
use Illuminate\Support\Str;

class WongDataSeeder extends Seeder
{
    public function run()
    {
        $user = \App\Models\User::where('email', 'demo@bravos.pe')->first() ?? \App\Models\User::first();
        $company = null;
        
        if ($user) {
            $company = $user->companies()->first();
        }
        
        if (!$company) {
            $company = Company::first();
        }

        if (!$company) {
            if ($user) {
                $this->command->info('Creating demo company for user ' . $user->email);
                $company = Company::create([
                    'owner_id' => $user->id,
                    'name' => 'Mi Empresa Demo',
                    'trade_name' => 'Demo Store',
                    'ruc' => '20600000001',
                    'email' => $user->email,
                    'is_active' => true,
                    'address' => 'Av. Demo 123',
                    'department' => 'Lima',
                    'province' => 'Lima',
                    'district' => 'Miraflores'
                ]);
                $user->companies()->attach($company->id, ['role' => 'admin', 'is_active' => true, 'joined_at' => now()]);
                $user->update(['current_company_id' => $company->id]);
            } else {
                $this->command->info('No user found. Seeding aborted. Please create a user first.');
                return;
            }
        }

        // Ensure default warehouse exists
        $warehouse = Warehouse::where('company_id', $company->id)->first();
        if (!$warehouse) {
             $warehouse = Warehouse::create([
                'company_id' => $company->id,
                'name' => 'Almacén Principal',
                'is_default' => true,
                'is_active' => true,
             ]);
        }

        $data = [
            'Frutas y Verduras' => [
                ['name' => 'Tomate Italiano x kg', 'price' => '7.29', 'image' => 'https://wongio.vtexassets.com/arquivos/ids/165228-144-144?v=636415350885670000&width=144&height=144&aspect=true', 'unit' => 'kg'],
                ['name' => 'Papa Amarilla Tumbay Procesada x kg', 'price' => '8.99', 'image' => 'https://wongio.vtexassets.com/arquivos/ids/165226-144-144?v=636415350874670000&width=144&height=144&aspect=true', 'unit' => 'kg'],
                ['name' => 'Palta Fuerte Verde x kg', 'price' => '10.99', 'image' => 'https://wongio.vtexassets.com/arquivos/ids/526196-144-144?v=637817098886800000&width=144&height=144&aspect=true', 'unit' => 'kg'],
                ['name' => 'Plátano de Seda Tipo Exportación en Bolsa x kg', 'price' => '6.49', 'image' => 'https://wongio.vtexassets.com/arquivos/ids/661136-144-144?v=638313467449870000&width=144&height=144&aspect=true', 'unit' => 'kg'],
            ],
            'Carnes y Aves' => [
                ['name' => 'Filete de Pechuga de Pollo x kg', 'price' => '25.40', 'image' => 'https://wongio.vtexassets.com/arquivos/ids/535986-144-144?v=637847130423530000&width=144&height=144&aspect=true', 'unit' => 'kg'],
                ['name' => 'Huevos Clásicos Pardos La Calera 30un', 'price' => '20.00', 'image' => 'https://wongio.vtexassets.com/arquivos/BODUM-TAG.png', 'unit' => 'un'],
                ['name' => 'Pechuga Especial de Pollo x kg', 'price' => '17.50', 'image' => 'https://wongio.vtexassets.com/arquivos/ids/535984-144-144?v=637847128615630000&width=144&height=144&aspect=true', 'unit' => 'kg'],
                ['name' => 'Huevos Pardos Wong Bandeja 15 Unid', 'price' => '8.90', 'image' => 'https://wongio.vtexassets.com/arquivos/BODUM-TAG.png', 'unit' => 'un'],
            ],
            'Bebidas' => [
                ['name' => 'Agua Sin Gas Mineral San Mateo Bidón 7L', 'price' => '7.90', 'image' => 'https://wongio.vtexassets.com/arquivos/ids/353212-144-144?v=637219031564630000&width=144&height=144&aspect=true', 'unit' => 'un'],
                ['name' => 'Agua Con Gas Mineral San Mateo Pack 6 Unidades de 600 ml c/u', 'price' => '9.20', 'image' => 'https://wongio.vtexassets.com/arquivos/ids/538389-144-144?v=637859220054630000&width=144&height=144&aspect=true', 'unit' => 'un'],
                ['name' => 'Sixpack Gaseosa Coca Cola Sin Azúcar Botella 300ml', 'price' => '8.70', 'image' => 'https://wongio.vtexassets.com/arquivos/ids/753543-144-144?v=638745147721730000&width=144&height=144&aspect=true', 'unit' => 'pack'],
                ['name' => 'Agua Sin Gas Mineral San Mateo Pack 6 Unidades de 600 ml c/u', 'price' => '9.20', 'image' => 'https://wongio.vtexassets.com/arquivos/ids/538388-144-144?v=637859220051500000&width=144&height=144&aspect=true', 'unit' => 'un'],
            ],
            'Abarrotes' => [
                ['name' => 'Sixpack x3 Galletas Rellenas Oreo Original 36g', 'price' => '14.30', 'image' => 'https://wongfood.vtexassets.com/arquivos/ids/767412-144-144?v=638811777702670000&width=144&height=144&aspect=true', 'unit' => 'pack'],
                ['name' => 'Pack x3 Sixpack Galletas ChokoSoda 36g', 'price' => '18.30', 'image' => 'https://wongfood.vtexassets.com/arquivos/ids/708446-144-144?v=638515101648170000&width=144&height=144&aspect=true', 'unit' => 'un'],
                ['name' => 'Arroz Extra Costeño 5kg', 'price' => '20.90', 'image' => 'https://wongio.vtexassets.com/arquivos/BODUM-TAG.png', 'unit' => 'un'],
                ['name' => 'Aceite Vegetal Primor Premium Botella 900ml', 'price' => '11.20', 'image' => 'https://wongio.vtexassets.com/arquivos/ids/762719-144-144?v=638796549846870000&width=144&height=144&aspect=true', 'unit' => 'un'],
            ],
            'Electrohogar' => [
                 ["name" => "Refrigerador Side by Side LG LS51BPP 509L Multi Air Flow Plateada", "price" => "2,199.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/759429-144-144?v=638781003635200000", "unit" => "un"],
                 ["name" => "Refrigeradora LG Multi Air Flow Plateado VT22BPY 215L", "price" => "1,199.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/780785-144-144?v=638890620489800000", "unit" => "un"],
                 ["name" => "Lavadora Carga Superior LG WT17DV6T 17 Kg AI DD Gris", "price" => "1,359.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/801482-144-144?v=638996781804970000", "unit" => "un"],
                 ["name" => "Oster Licuadora Osterizer 250-22 600W", "price" => "229.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/165175-144-144?v=638176185242230000", "unit" => "un"],
                 ["name" => "Horno Eléctrico Imaco Rosticero 75L Heb75R", "price" => "549.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/728922-144-144?v=638645134878500000", "unit" => "un"],
                 ["name" => "Lavadora Carga Superior LG WT13WPBK 13kg Smart Motion Blanco", "price" => "1,099.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/680835-144-144?v=638380416746800000", "unit" => "un"],
                 ["name" => "Horno Microondas LG MS2032GAS 20L EasyClean Negro", "price" => "329.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/673803-144-144?v=638351376568500000", "unit" => "un"],
                 ["name" => "Lavadora Carga Superior LG WT19BVTB 19 Kg TurboDrum Negro Claro", "price" => "1,499.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/793668-144-144?v=638956498089500000", "unit" => "un"],
                 ["name" => "Refrigeradora Samsung TMF 341L RT35DG5720S9/PE", "price" => "1,549.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/698413-144-144?v=638479354216430000", "unit" => "un"],
                 ["name" => "Refrigeradora Indurama Ri-359I No Frost 2 Puertas", "price" => "899.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/727304-144-144?v=638633145696970000", "unit" => "un"],
                 ["name" => "Arrocera Recubrimiento DiamondForce 1.8Lt CKSTRCB10DFSKE Sake Oster", "price" => "109.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/789455-144-144?v=638930469868770000", "unit" => "un"],
                 ["name" => "Microondas Midea Practia 20Lts", "price" => "199.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/758743-144-144?v=638778406976430000", "unit" => "un"],
                 ["name" => "Refrigeradora Samsung 234L RT22FARADS8/PE All Around Cooling", "price" => "1,149.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/627559-144-144?v=638170873345330000", "unit" => "un"],
                 ["name" => "Ventilador 3 en 1 16\" Nex 50W Negro", "price" => "79.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/813643-144-144?v=639052152324200000", "unit" => "un"],
                 ["name" => "Microondas LG MH7032JAS EasyClean Negro", "price" => "419.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/712571-144-144?v=638548581703570000", "unit" => "un"]
            ],
            'Tecnología' => [
                 ["name" => "Tablet Lenovo Tab MediaTek Helio G85 4GB RAM 128 GB 10.1\" WUXGA", "price" => "519.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/791101-144-144?v=638941485864300000", "unit" => "un"],
                 ["name" => "Impresora Multifuncional Hp Smart Tank 750", "price" => "899.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/530350-144-144?v=637826508977900000", "unit" => "un"],
                 ["name" => "Tablet Lenovo Tab One MediaTek Helio G85 4GB RAM 128 GB 8.7\" HD", "price" => "419.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/789247-144-144?v=638925933679130000", "unit" => "un"],
                 ["name" => "Tablets Ideatab Lenovo Wifi 4GB RAM|128GB + Folio + Lápiz", "price" => "629.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/801264-144-144?v=638992677974670000", "unit" => "un"],
                 ["name" => "Epson Impresora Multifuncional Inalámbrica L3250", "price" => "769.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/751922-144-144?v=638739309752400000", "unit" => "un"],
                 ["name" => "Mochila Kuzler Ligera de Viaje", "price" => "39.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/715434-144-144?v=638564134292930000", "unit" => "un"],
                 ["name" => "Notebook HP 15-FC0068LA 8Gb 512Gb w11 Rosegold", "price" => "1,649.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/725686-144-144?v=638627097947230000", "unit" => "un"],
                 ["name" => "Tablet Redmi Pad 2 Pro 6GB+128GB Graphite Gray", "price" => "1,099.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/803122-144-144?v=639003153797370000", "unit" => "un"],
                 ["name" => "Notebook HP CI5-1334U 8Gb 512GB 15.6\" 15-Fd0020la", "price" => "1,999.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/770379-144-144?v=638835537668030000", "unit" => "un"],
                 ["name" => "Impresora Ecotank Epson Multifuncional L6370", "price" => "1,599.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/789029-144-144?v=638923666080270000", "unit" => "un"],
                 ["name" => "Mouse Inalámbrico Nex MSINA211 Negro", "price" => "9.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/759110-144-144?v=638779163639600000", "unit" => "un"],
                 ["name" => "Impresora Multifuncional Canon Inalámbrica G3170", "price" => "699.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/695467-144-144?v=638466506587770000", "unit" => "un"],
                 ["name" => "Impresora Todo en Uno HP Smart Tank 580", "price" => "599.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/626615-144-144?v=638167659142670000", "unit" => "un"],
                 ["name" => "Impresora Multifuncional Brother DCPT230", "price" => "549.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/744505-144-144?v=638701626830030000", "unit" => "un"],
                 ["name" => "Hp Cartucho de Tinta 662XL Negro", "price" => "115.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/172591-144-144?v=636440009144000000", "unit" => "un"]
            ],
            'Dormitorio' => [
                 ["name" => "Toalla de Baño Blanco 100% Algodón 600g", "price" => "39.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/607553-144-144?v=638083533653500000", "unit" => "un"],
                 ["name" => "Cama Per Paraíso 1.5 Plazas Acero+ 1 Almohada+ 1 Protector", "price" => "389.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/808997-144-144?v=639020974523600000", "unit" => "un"],
                 ["name" => "Dormitorio Per Paraíso 2 Plazas Acero+ 2 Almohadas+ 1 Protector", "price" => "529.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/809002-144-144?v=639020974544030000", "unit" => "un"],
                 ["name" => "Krea Almohada Twin 65 x 50 cm Pack 2 unid", "price" => "26.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/418423-144-144?v=637510144302300000", "unit" => "un"],
                 ["name" => "Cama Per Paraíso 2 Plazas Acero+ 2 Almohadas+ 1 Protector", "price" => "469.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/808998-144-144?v=639020974527830000", "unit" => "un"],
                 ["name" => "Colchón Paraíso Fantasía 1 Plazas", "price" => "199.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/701562-144-144?v=638496525851000000", "unit" => "un"],
                 ["name" => "Toalla de Microfibra Extra Grande 102 x 175 cm Surtido", "price" => "49.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/725810-144-144?v=638627961747830000", "unit" => "un"],
                 ["name" => "Cama Per Paraíso 2 Plazas Acero + Sofá Cama + 2 Almohadas + 1 Protector", "price" => "489.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/809006-144-144?v=639020974562000000", "unit" => "un"],
                 ["name" => "Closet M+Design 8 Puertas 4 Cajones 183x40x177cm Tabaco", "price" => "479.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/700591-144-144?v=638490803786900000", "unit" => "un"],
                 ["name" => "Dormitorio Per Paraíso 1.5 Plazas + 1 Almohada+ 1 Protector", "price" => "449.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/809001-144-144?v=639020974539830000", "unit" => "un"],
                 ["name" => "Toalla de Baño Castle 100% Algodón 600g", "price" => "39.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/607557-144-144?v=638083533665400000", "unit" => "un"],
                 ["name" => "Pura Vida Toalla de Microfibra Deportiva 80 x 130 cm Surtido", "price" => "39.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/725809-144-144?v=638627961745630000", "unit" => "un"],
                 ["name" => "Toalla de Mano Blanco 100% Algodón 600g", "price" => "12.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/607548-144-144?v=638083533629270000", "unit" => "un"],
                 ["name" => "Krea Juego de Sábanas Lisas 1.5 Plazas 144 Hilos Blanco", "price" => "74.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/417548-144-144?v=637508150287230000", "unit" => "un"],
                 ["name" => "Forli Colchón Pocket Queen + 2 Almohadas", "price" => "719.00", "image" => "https://wongio.vtexassets.com/arquivos/ids/754630-144-144?v=638750865722300000", "unit" => "un"]
            ],
            'Juguetería' => [
                 ["name" => "The Elf On The Shelf Niño Ojos Azules", "price" => "49.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/790579-144-144?v=638936302784000000", "unit" => "un"],
                 ["name" => "The Elf On The Shelf Niña Ojos Azules", "price" => "49.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/790580-144-144?v=638936302787300000", "unit" => "un"],
                 ["name" => "Kit Elfo Polar props", "price" => "99.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/790582-144-144?v=638936302794330000", "unit" => "un"],
                 ["name" => "Figura Five Nights At Freddys 15cm", "price" => "159.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/796631-144-144?v=638971835195670000", "unit" => "un"],
                 ["name" => "Bebes Amigos Sylvanian Sorpresa", "price" => "29.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/793179-144-144?v=638953691319200000", "unit" => "un"],
                 ["name" => "Figura Jurrasic World Mosasaurus", "price" => "349.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/771862-144-144?v=638841478288630000", "unit" => "un"],
                 ["name" => "Figura Básica Five Nights At Freddys", "price" => "59.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/796629-144-144?v=638971835186630000", "unit" => "un"],
                 ["name" => "Muñeco Interactivo Little Live Pets My Walking Penguin", "price" => "99.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/732527-144-144?v=638654098407670000", "unit" => "un"],
                 ["name" => "Muñeco Interactivo Little Live Pets My Baby Monkey", "price" => "109.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/732506-144-144?v=638654098336130000", "unit" => "un"],
                 ["name" => "Muñeco Little Live Pets Cerdito", "price" => "99.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/601662-144-144?v=638054375822930000", "unit" => "un"],
                 ["name" => "Muñeca Bratz Goin Out Doll", "price" => "49.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/754859-144-144?v=638751514023700000", "unit" => "un"],
                 ["name" => "Juego de Mesa Lúdico Hitster Juego", "price" => "89.99", "image" => "https://wongio.vtexassets.com/arquivos/ids/747129-144-144?v=638720625970400000", "unit" => "un"],
                 ["name" => "Peluche Llavero Five Nights at Freddys 10cm", "price" => "39.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/796638-144-144?v=638971835219330000", "unit" => "un"],
                 ["name" => "Juego Little Live Pets Tengo que ir Jirafa", "price" => "89.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/790573-144-144?v=638936302763300000", "unit" => "un"],
                 ["name" => "Lego Technic 42204 Fast and Furious Toyota Supra MK4 810pzs", "price" => "209.90", "image" => "https://wongio.vtexassets.com/arquivos/ids/775024-144-144?v=638858002061100000", "unit" => "un"]
            ]
        ];

        foreach ($data as $categoryName => $products) {
            $category = Category::withTrashed()->firstOrCreate(
                [
                    'company_id' => $company->id,
                    'slug' => Str::slug($categoryName)
                ],
                [
                    'name' => $categoryName,
                    'is_active' => true
                ]
            );
            
            if ($category->trashed()) {
                $category->restore();
            }

            foreach ($products as $item) {
                // Sanitize price
                $priceStr = str_replace(['S/', ' ', ','], '', $item['price']);
                if (empty($priceStr)) $priceStr = "0";
                
                $price = (float) $priceStr;

                $product = Product::withTrashed()
                    ->where('company_id', $company->id)
                    ->where('name', $item['name'])
                    ->first();

                if ($product) {
                    if ($product->trashed()) {
                        $product->restore();
                    }
                    // Update category if needed? Not strictly necessary for demo
                } else {
                    $maxRetries = 5;
                    $retry = 0;
                    while ($retry < $maxRetries) {
                        try {
                            $product = Product::create([
                                'company_id' => $company->id,
                                'category_id' => $category->id,
                                'name' => $item['name'],
                                'code' => 'PROD-' . Str::upper(Str::random(8)),
                                'sale_price' => $price,
                                'purchase_price' => $price * 0.7, // 30% margin
                                'image' => $item['image'],
                                'unit_name' => str_replace('un', 'UNIDAD', $item['unit']),
                                'unit_code' => $item['unit'] === 'kg' ? 'KGM' : 'NIU', 
                                'min_stock' => 5,
                                'is_active' => true
                            ]);
                            break;
                        } catch (\Illuminate\Database\QueryException $e) {
                            if (str_contains($e->getMessage(), 'Duplicate entry') && str_contains($e->getMessage(), 'code')) {
                                $retry++;
                                continue;
                            }
                            // If it's name collision (race condition or weirdness), we might catch it too?
                            if (str_contains($e->getMessage(), 'Duplicate entry') && str_contains($e->getMessage(), 'name')) {
                                // If name collision happens yet we didn't find it above, it means it's a hard concurrency issue or phantom read?
                                // Just find it again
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

                // Create Stock
                try {
                    Stock::firstOrCreate([
                        'product_id' => $product->id,
                        'warehouse_id' => $warehouse->id
                    ], [
                        'quantity' => 50,
                        'reserved' => 0
                    ]);
                } catch (\Exception $e) {
                    // Ignore
                }
            }
        }
        
        $this->command->info('Wong seed data inserted successfully: ' . count($data) . ' categories.');
    }
}
