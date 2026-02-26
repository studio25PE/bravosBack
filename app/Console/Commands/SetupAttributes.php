<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Company;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;

class SetupAttributes extends Command
{
    protected $signature = 'inventory:setup-attributes {company_id?}';
    protected $description = 'Create standard attributes and link them to categories';

    public function handle()
    {
        $companyId = $this->argument('company_id') ?? 'a0f37619-34c1-44e9-a5c7-4e8d47e5c442';
        $company = Company::findOrFail($companyId);
        $this->info("Setting up attributes for company: {$company->business_name}");

        $definitions = [
            'Color' => [
                'type' => 'text',
                'values' => ['Negro', 'Blanco', 'Azul', 'Rojo', 'Verde', 'Amarillo', 'Gris', 'Beige', 'Marron', 'Rosa', 'Morado', 'Naranja', 'Dorado', 'Plateado', 'Multicolor'],
                'categories' => ['Vestuario', 'Zapatilla', 'Muebles', 'Decoracion', 'Carteras', 'Dormitorio', 'Lentes', 'Ropa', 'Shorts']
            ],
            'Talla Ropa' => [
                'type' => 'text',
                'values' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'Standard'],
                'categories' => ['Vestuario', 'Ropa', 'Shorts']
            ],
            'Talla Calzado' => [
                'type' => 'text',
                'values' => array_map('strval', range(35, 45)),
                'categories' => ['Zapatilla']
            ],
            'Material' => [
                'type' => 'text',
                'values' => ['Algodón', 'Poliéster', 'Cuero', 'Sintético', 'Madera', 'Metal', 'Vidrio', 'Plástico', 'Melamina'],
                'categories' => ['Muebles', 'Decoracion', 'Carteras', 'Dormitorio', 'Vestuario']
            ],
            'Género' => [
                'type' => 'text',
                'values' => ['Hombre', 'Mujer', 'Unisex', 'Niño', 'Niña'],
                'categories' => ['Vestuario', 'Zapatilla', 'Lentes', 'Carteras', 'Relojes', 'Ropa']
            ],
            'Medida Cama' => [
                'type' => 'text',
                'values' => ['1 Plaza', '1.5 Plazas', '2 Plazas', 'Queen', 'King'],
                'categories' => ['Dormitorio']
            ]
        ];

        foreach ($definitions as $name => $def) {
            $attribute = Attribute::firstOrCreate(
                ['company_id' => $company->id, 'name' => $name],
                ['type' => $def['type'], 'is_active' => true, 'slug' => \Illuminate\Support\Str::slug($name)]
            );

            $this->info("Attribute: {$name}");

            // Create Values
            foreach ($def['values'] as $idx => $val) {
                AttributeValue::firstOrCreate(
                    ['attribute_id' => $attribute->id, 'value' => $val],
                    ['sort_order' => $idx, 'is_active' => true]
                );
            }

            // Link to Categories
            $cats = Category::where('company_id', $company->id)->get();
            foreach ($cats as $cat) {
                foreach ($def['categories'] as $keyword) {
                    if (stripos($cat->name, $keyword) !== false) {
                        // Check if already linked
                        if (!$cat->attributes()->where('attribute_id', $attribute->id)->exists()) {
                            $cat->attributes()->attach($attribute->id);
                            $this->info("  Linked to: {$cat->name}");
                        }
                    }
                }
            }
        }

        $this->info('Attributes setup completed.');
    }
}
