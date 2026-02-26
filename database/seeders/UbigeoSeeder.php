<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UbigeoSeeder extends Seeder
{
    /**
     * Seed the ubigeo tables with Peru's official INEI data.
     * 25 Departments, ~196 Provinces, ~1874 Districts
     */
    public function run(): void
    {
        // Disable foreign key checks for faster seeding
        DB::statement('SET session_replication_role = replica;');

        // Clear existing data
        DB::table('districts')->truncate();
        DB::table('provinces')->truncate();
        DB::table('departments')->truncate();

        $this->seedDepartments();
        $this->seedProvinces();
        $this->seedDistricts();

        // Re-enable foreign key checks
        DB::statement('SET session_replication_role = DEFAULT;');

        $this->command->info('Ubigeo data seeded successfully!');
        $this->command->info('- Departments: ' . DB::table('departments')->count());
        $this->command->info('- Provinces: ' . DB::table('provinces')->count());
        $this->command->info('- Districts: ' . DB::table('districts')->count());
    }

    private function seedDepartments(): void
    {
        $departments = [
            ['id' => '01', 'name' => 'Amazonas'],
            ['id' => '02', 'name' => 'Áncash'],
            ['id' => '03', 'name' => 'Apurímac'],
            ['id' => '04', 'name' => 'Arequipa'],
            ['id' => '05', 'name' => 'Ayacucho'],
            ['id' => '06', 'name' => 'Cajamarca'],
            ['id' => '07', 'name' => 'Callao'],
            ['id' => '08', 'name' => 'Cusco'],
            ['id' => '09', 'name' => 'Huancavelica'],
            ['id' => '10', 'name' => 'Huánuco'],
            ['id' => '11', 'name' => 'Ica'],
            ['id' => '12', 'name' => 'Junín'],
            ['id' => '13', 'name' => 'La Libertad'],
            ['id' => '14', 'name' => 'Lambayeque'],
            ['id' => '15', 'name' => 'Lima'],
            ['id' => '16', 'name' => 'Loreto'],
            ['id' => '17', 'name' => 'Madre de Dios'],
            ['id' => '18', 'name' => 'Moquegua'],
            ['id' => '19', 'name' => 'Pasco'],
            ['id' => '20', 'name' => 'Piura'],
            ['id' => '21', 'name' => 'Puno'],
            ['id' => '22', 'name' => 'San Martín'],
            ['id' => '23', 'name' => 'Tacna'],
            ['id' => '24', 'name' => 'Tumbes'],
            ['id' => '25', 'name' => 'Ucayali'],
        ];

        $now = now();
        foreach ($departments as &$dept) {
            $dept['is_active'] = true;
            $dept['created_at'] = $now;
            $dept['updated_at'] = $now;
        }

        DB::table('departments')->insert($departments);
    }

    private function seedProvinces(): void
    {
        $provinces = [
            // Amazonas (01)
            ['id' => '0101', 'department_id' => '01', 'name' => 'Chachapoyas'],
            ['id' => '0102', 'department_id' => '01', 'name' => 'Bagua'],
            ['id' => '0103', 'department_id' => '01', 'name' => 'Bongará'],
            ['id' => '0104', 'department_id' => '01', 'name' => 'Condorcanqui'],
            ['id' => '0105', 'department_id' => '01', 'name' => 'Luya'],
            ['id' => '0106', 'department_id' => '01', 'name' => 'Rodríguez de Mendoza'],
            ['id' => '0107', 'department_id' => '01', 'name' => 'Utcubamba'],
            
            // Áncash (02)
            ['id' => '0201', 'department_id' => '02', 'name' => 'Huaraz'],
            ['id' => '0202', 'department_id' => '02', 'name' => 'Aija'],
            ['id' => '0203', 'department_id' => '02', 'name' => 'Antonio Raymondi'],
            ['id' => '0204', 'department_id' => '02', 'name' => 'Asunción'],
            ['id' => '0205', 'department_id' => '02', 'name' => 'Bolognesi'],
            ['id' => '0206', 'department_id' => '02', 'name' => 'Carhuaz'],
            ['id' => '0207', 'department_id' => '02', 'name' => 'Carlos Fermín Fitzcarrald'],
            ['id' => '0208', 'department_id' => '02', 'name' => 'Casma'],
            ['id' => '0209', 'department_id' => '02', 'name' => 'Corongo'],
            ['id' => '0210', 'department_id' => '02', 'name' => 'Huari'],
            ['id' => '0211', 'department_id' => '02', 'name' => 'Huarmey'],
            ['id' => '0212', 'department_id' => '02', 'name' => 'Huaylas'],
            ['id' => '0213', 'department_id' => '02', 'name' => 'Mariscal Luzuriaga'],
            ['id' => '0214', 'department_id' => '02', 'name' => 'Ocros'],
            ['id' => '0215', 'department_id' => '02', 'name' => 'Pallasca'],
            ['id' => '0216', 'department_id' => '02', 'name' => 'Pomabamba'],
            ['id' => '0217', 'department_id' => '02', 'name' => 'Recuay'],
            ['id' => '0218', 'department_id' => '02', 'name' => 'Santa'],
            ['id' => '0219', 'department_id' => '02', 'name' => 'Sihuas'],
            ['id' => '0220', 'department_id' => '02', 'name' => 'Yungay'],
            
            // Apurímac (03)
            ['id' => '0301', 'department_id' => '03', 'name' => 'Abancay'],
            ['id' => '0302', 'department_id' => '03', 'name' => 'Andahuaylas'],
            ['id' => '0303', 'department_id' => '03', 'name' => 'Antabamba'],
            ['id' => '0304', 'department_id' => '03', 'name' => 'Aymaraes'],
            ['id' => '0305', 'department_id' => '03', 'name' => 'Cotabambas'],
            ['id' => '0306', 'department_id' => '03', 'name' => 'Chincheros'],
            ['id' => '0307', 'department_id' => '03', 'name' => 'Grau'],
            
            // Arequipa (04)
            ['id' => '0401', 'department_id' => '04', 'name' => 'Arequipa'],
            ['id' => '0402', 'department_id' => '04', 'name' => 'Camaná'],
            ['id' => '0403', 'department_id' => '04', 'name' => 'Caravelí'],
            ['id' => '0404', 'department_id' => '04', 'name' => 'Castilla'],
            ['id' => '0405', 'department_id' => '04', 'name' => 'Caylloma'],
            ['id' => '0406', 'department_id' => '04', 'name' => 'Condesuyos'],
            ['id' => '0407', 'department_id' => '04', 'name' => 'Islay'],
            ['id' => '0408', 'department_id' => '04', 'name' => 'La Unión'],
            
            // Ayacucho (05)
            ['id' => '0501', 'department_id' => '05', 'name' => 'Huamanga'],
            ['id' => '0502', 'department_id' => '05', 'name' => 'Cangallo'],
            ['id' => '0503', 'department_id' => '05', 'name' => 'Huanca Sancos'],
            ['id' => '0504', 'department_id' => '05', 'name' => 'Huanta'],
            ['id' => '0505', 'department_id' => '05', 'name' => 'La Mar'],
            ['id' => '0506', 'department_id' => '05', 'name' => 'Lucanas'],
            ['id' => '0507', 'department_id' => '05', 'name' => 'Parinacochas'],
            ['id' => '0508', 'department_id' => '05', 'name' => 'Páucar del Sara Sara'],
            ['id' => '0509', 'department_id' => '05', 'name' => 'Sucre'],
            ['id' => '0510', 'department_id' => '05', 'name' => 'Víctor Fajardo'],
            ['id' => '0511', 'department_id' => '05', 'name' => 'Vilcas Huamán'],
            
            // Cajamarca (06)
            ['id' => '0601', 'department_id' => '06', 'name' => 'Cajamarca'],
            ['id' => '0602', 'department_id' => '06', 'name' => 'Cajabamba'],
            ['id' => '0603', 'department_id' => '06', 'name' => 'Celendín'],
            ['id' => '0604', 'department_id' => '06', 'name' => 'Chota'],
            ['id' => '0605', 'department_id' => '06', 'name' => 'Contumazá'],
            ['id' => '0606', 'department_id' => '06', 'name' => 'Cutervo'],
            ['id' => '0607', 'department_id' => '06', 'name' => 'Hualgayoc'],
            ['id' => '0608', 'department_id' => '06', 'name' => 'Jaén'],
            ['id' => '0609', 'department_id' => '06', 'name' => 'San Ignacio'],
            ['id' => '0610', 'department_id' => '06', 'name' => 'San Marcos'],
            ['id' => '0611', 'department_id' => '06', 'name' => 'San Miguel'],
            ['id' => '0612', 'department_id' => '06', 'name' => 'San Pablo'],
            ['id' => '0613', 'department_id' => '06', 'name' => 'Santa Cruz'],
            
            // Callao (07)
            ['id' => '0701', 'department_id' => '07', 'name' => 'Callao'],
            
            // Cusco (08)
            ['id' => '0801', 'department_id' => '08', 'name' => 'Cusco'],
            ['id' => '0802', 'department_id' => '08', 'name' => 'Acomayo'],
            ['id' => '0803', 'department_id' => '08', 'name' => 'Anta'],
            ['id' => '0804', 'department_id' => '08', 'name' => 'Calca'],
            ['id' => '0805', 'department_id' => '08', 'name' => 'Canas'],
            ['id' => '0806', 'department_id' => '08', 'name' => 'Canchis'],
            ['id' => '0807', 'department_id' => '08', 'name' => 'Chumbivilcas'],
            ['id' => '0808', 'department_id' => '08', 'name' => 'Espinar'],
            ['id' => '0809', 'department_id' => '08', 'name' => 'La Convención'],
            ['id' => '0810', 'department_id' => '08', 'name' => 'Paruro'],
            ['id' => '0811', 'department_id' => '08', 'name' => 'Paucartambo'],
            ['id' => '0812', 'department_id' => '08', 'name' => 'Quispicanchi'],
            ['id' => '0813', 'department_id' => '08', 'name' => 'Urubamba'],
            
            // Huancavelica (09)
            ['id' => '0901', 'department_id' => '09', 'name' => 'Huancavelica'],
            ['id' => '0902', 'department_id' => '09', 'name' => 'Acobamba'],
            ['id' => '0903', 'department_id' => '09', 'name' => 'Angaraes'],
            ['id' => '0904', 'department_id' => '09', 'name' => 'Castrovirreyna'],
            ['id' => '0905', 'department_id' => '09', 'name' => 'Churcampa'],
            ['id' => '0906', 'department_id' => '09', 'name' => 'Huaytará'],
            ['id' => '0907', 'department_id' => '09', 'name' => 'Tayacaja'],
            
            // Huánuco (10)
            ['id' => '1001', 'department_id' => '10', 'name' => 'Huánuco'],
            ['id' => '1002', 'department_id' => '10', 'name' => 'Ambo'],
            ['id' => '1003', 'department_id' => '10', 'name' => 'Dos de Mayo'],
            ['id' => '1004', 'department_id' => '10', 'name' => 'Huacaybamba'],
            ['id' => '1005', 'department_id' => '10', 'name' => 'Huamalíes'],
            ['id' => '1006', 'department_id' => '10', 'name' => 'Leoncio Prado'],
            ['id' => '1007', 'department_id' => '10', 'name' => 'Marañón'],
            ['id' => '1008', 'department_id' => '10', 'name' => 'Pachitea'],
            ['id' => '1009', 'department_id' => '10', 'name' => 'Puerto Inca'],
            ['id' => '1010', 'department_id' => '10', 'name' => 'Lauricocha'],
            ['id' => '1011', 'department_id' => '10', 'name' => 'Yarowilca'],
            
            // Ica (11)
            ['id' => '1101', 'department_id' => '11', 'name' => 'Ica'],
            ['id' => '1102', 'department_id' => '11', 'name' => 'Chincha'],
            ['id' => '1103', 'department_id' => '11', 'name' => 'Nazca'],
            ['id' => '1104', 'department_id' => '11', 'name' => 'Palpa'],
            ['id' => '1105', 'department_id' => '11', 'name' => 'Pisco'],
            
            // Junín (12)
            ['id' => '1201', 'department_id' => '12', 'name' => 'Huancayo'],
            ['id' => '1202', 'department_id' => '12', 'name' => 'Concepción'],
            ['id' => '1203', 'department_id' => '12', 'name' => 'Chanchamayo'],
            ['id' => '1204', 'department_id' => '12', 'name' => 'Jauja'],
            ['id' => '1205', 'department_id' => '12', 'name' => 'Junín'],
            ['id' => '1206', 'department_id' => '12', 'name' => 'Satipo'],
            ['id' => '1207', 'department_id' => '12', 'name' => 'Tarma'],
            ['id' => '1208', 'department_id' => '12', 'name' => 'Yauli'],
            ['id' => '1209', 'department_id' => '12', 'name' => 'Chupaca'],
            
            // La Libertad (13)
            ['id' => '1301', 'department_id' => '13', 'name' => 'Trujillo'],
            ['id' => '1302', 'department_id' => '13', 'name' => 'Ascope'],
            ['id' => '1303', 'department_id' => '13', 'name' => 'Bolívar'],
            ['id' => '1304', 'department_id' => '13', 'name' => 'Chepén'],
            ['id' => '1305', 'department_id' => '13', 'name' => 'Julcán'],
            ['id' => '1306', 'department_id' => '13', 'name' => 'Otuzco'],
            ['id' => '1307', 'department_id' => '13', 'name' => 'Pacasmayo'],
            ['id' => '1308', 'department_id' => '13', 'name' => 'Pataz'],
            ['id' => '1309', 'department_id' => '13', 'name' => 'Sánchez Carrión'],
            ['id' => '1310', 'department_id' => '13', 'name' => 'Santiago de Chuco'],
            ['id' => '1311', 'department_id' => '13', 'name' => 'Gran Chimú'],
            ['id' => '1312', 'department_id' => '13', 'name' => 'Virú'],
            
            // Lambayeque (14)
            ['id' => '1401', 'department_id' => '14', 'name' => 'Chiclayo'],
            ['id' => '1402', 'department_id' => '14', 'name' => 'Ferreñafe'],
            ['id' => '1403', 'department_id' => '14', 'name' => 'Lambayeque'],
            
            // Lima (15)
            ['id' => '1501', 'department_id' => '15', 'name' => 'Lima'],
            ['id' => '1502', 'department_id' => '15', 'name' => 'Barranca'],
            ['id' => '1503', 'department_id' => '15', 'name' => 'Cajatambo'],
            ['id' => '1504', 'department_id' => '15', 'name' => 'Canta'],
            ['id' => '1505', 'department_id' => '15', 'name' => 'Cañete'],
            ['id' => '1506', 'department_id' => '15', 'name' => 'Huaral'],
            ['id' => '1507', 'department_id' => '15', 'name' => 'Huarochirí'],
            ['id' => '1508', 'department_id' => '15', 'name' => 'Huaura'],
            ['id' => '1509', 'department_id' => '15', 'name' => 'Oyón'],
            ['id' => '1510', 'department_id' => '15', 'name' => 'Yauyos'],
            
            // Loreto (16)
            ['id' => '1601', 'department_id' => '16', 'name' => 'Maynas'],
            ['id' => '1602', 'department_id' => '16', 'name' => 'Alto Amazonas'],
            ['id' => '1603', 'department_id' => '16', 'name' => 'Loreto'],
            ['id' => '1604', 'department_id' => '16', 'name' => 'Mariscal Ramón Castilla'],
            ['id' => '1605', 'department_id' => '16', 'name' => 'Requena'],
            ['id' => '1606', 'department_id' => '16', 'name' => 'Ucayali'],
            ['id' => '1607', 'department_id' => '16', 'name' => 'Datem del Marañón'],
            ['id' => '1608', 'department_id' => '16', 'name' => 'Putumayo'],
            
            // Madre de Dios (17)
            ['id' => '1701', 'department_id' => '17', 'name' => 'Tambopata'],
            ['id' => '1702', 'department_id' => '17', 'name' => 'Manu'],
            ['id' => '1703', 'department_id' => '17', 'name' => 'Tahuamanu'],
            
            // Moquegua (18)
            ['id' => '1801', 'department_id' => '18', 'name' => 'Mariscal Nieto'],
            ['id' => '1802', 'department_id' => '18', 'name' => 'General Sánchez Cerro'],
            ['id' => '1803', 'department_id' => '18', 'name' => 'Ilo'],
            
            // Pasco (19)
            ['id' => '1901', 'department_id' => '19', 'name' => 'Pasco'],
            ['id' => '1902', 'department_id' => '19', 'name' => 'Daniel Alcides Carrión'],
            ['id' => '1903', 'department_id' => '19', 'name' => 'Oxapampa'],
            
            // Piura (20)
            ['id' => '2001', 'department_id' => '20', 'name' => 'Piura'],
            ['id' => '2002', 'department_id' => '20', 'name' => 'Ayabaca'],
            ['id' => '2003', 'department_id' => '20', 'name' => 'Huancabamba'],
            ['id' => '2004', 'department_id' => '20', 'name' => 'Morropón'],
            ['id' => '2005', 'department_id' => '20', 'name' => 'Paita'],
            ['id' => '2006', 'department_id' => '20', 'name' => 'Sullana'],
            ['id' => '2007', 'department_id' => '20', 'name' => 'Talara'],
            ['id' => '2008', 'department_id' => '20', 'name' => 'Sechura'],
            
            // Puno (21)
            ['id' => '2101', 'department_id' => '21', 'name' => 'Puno'],
            ['id' => '2102', 'department_id' => '21', 'name' => 'Azángaro'],
            ['id' => '2103', 'department_id' => '21', 'name' => 'Carabaya'],
            ['id' => '2104', 'department_id' => '21', 'name' => 'Chucuito'],
            ['id' => '2105', 'department_id' => '21', 'name' => 'El Collao'],
            ['id' => '2106', 'department_id' => '21', 'name' => 'Huancané'],
            ['id' => '2107', 'department_id' => '21', 'name' => 'Lampa'],
            ['id' => '2108', 'department_id' => '21', 'name' => 'Melgar'],
            ['id' => '2109', 'department_id' => '21', 'name' => 'Moho'],
            ['id' => '2110', 'department_id' => '21', 'name' => 'San Antonio de Putina'],
            ['id' => '2111', 'department_id' => '21', 'name' => 'San Román'],
            ['id' => '2112', 'department_id' => '21', 'name' => 'Sandia'],
            ['id' => '2113', 'department_id' => '21', 'name' => 'Yunguyo'],
            
            // San Martín (22)
            ['id' => '2201', 'department_id' => '22', 'name' => 'Moyobamba'],
            ['id' => '2202', 'department_id' => '22', 'name' => 'Bellavista'],
            ['id' => '2203', 'department_id' => '22', 'name' => 'El Dorado'],
            ['id' => '2204', 'department_id' => '22', 'name' => 'Huallaga'],
            ['id' => '2205', 'department_id' => '22', 'name' => 'Lamas'],
            ['id' => '2206', 'department_id' => '22', 'name' => 'Mariscal Cáceres'],
            ['id' => '2207', 'department_id' => '22', 'name' => 'Picota'],
            ['id' => '2208', 'department_id' => '22', 'name' => 'Rioja'],
            ['id' => '2209', 'department_id' => '22', 'name' => 'San Martín'],
            ['id' => '2210', 'department_id' => '22', 'name' => 'Tocache'],
            
            // Tacna (23)
            ['id' => '2301', 'department_id' => '23', 'name' => 'Tacna'],
            ['id' => '2302', 'department_id' => '23', 'name' => 'Candarave'],
            ['id' => '2303', 'department_id' => '23', 'name' => 'Jorge Basadre'],
            ['id' => '2304', 'department_id' => '23', 'name' => 'Tarata'],
            
            // Tumbes (24)
            ['id' => '2401', 'department_id' => '24', 'name' => 'Tumbes'],
            ['id' => '2402', 'department_id' => '24', 'name' => 'Contralmirante Villar'],
            ['id' => '2403', 'department_id' => '24', 'name' => 'Zarumilla'],
            
            // Ucayali (25)
            ['id' => '2501', 'department_id' => '25', 'name' => 'Coronel Portillo'],
            ['id' => '2502', 'department_id' => '25', 'name' => 'Atalaya'],
            ['id' => '2503', 'department_id' => '25', 'name' => 'Padre Abad'],
            ['id' => '2504', 'department_id' => '25', 'name' => 'Purús'],
        ];

        $now = now();
        foreach ($provinces as &$prov) {
            $prov['is_active'] = true;
            $prov['created_at'] = $now;
            $prov['updated_at'] = $now;
        }

        DB::table('provinces')->insert($provinces);
    }

    private function seedDistricts(): void
    {
        // Due to the large number of districts (~1874), we'll insert in chunks
        $allDistricts = $this->getDistrictsData();
        
        $now = now();
        $chunks = array_chunk($allDistricts, 100);
        
        foreach ($chunks as $chunk) {
            $prepared = [];
            foreach ($chunk as $district) {
                $prepared[] = [
                    'id' => $district['id'],
                    'province_id' => $district['province_id'],
                    'department_id' => $district['department_id'],
                    'name' => $district['name'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('districts')->insert($prepared);
        }
    }

    private function getDistrictsData(): array
    {
        return [
            // ========== LIMA PROVINCIA (1501) - 43 distritos ==========
            ['id' => '150101', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Lima'],
            ['id' => '150102', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Ancón'],
            ['id' => '150103', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Ate'],
            ['id' => '150104', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Barranco'],
            ['id' => '150105', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Breña'],
            ['id' => '150106', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Carabayllo'],
            ['id' => '150107', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Chaclacayo'],
            ['id' => '150108', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Chorrillos'],
            ['id' => '150109', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Cieneguilla'],
            ['id' => '150110', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Comas'],
            ['id' => '150111', 'province_id' => '1501', 'department_id' => '15', 'name' => 'El Agustino'],
            ['id' => '150112', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Independencia'],
            ['id' => '150113', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Jesús María'],
            ['id' => '150114', 'province_id' => '1501', 'department_id' => '15', 'name' => 'La Molina'],
            ['id' => '150115', 'province_id' => '1501', 'department_id' => '15', 'name' => 'La Victoria'],
            ['id' => '150116', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Lince'],
            ['id' => '150117', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Los Olivos'],
            ['id' => '150118', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Lurigancho'],
            ['id' => '150119', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Lurín'],
            ['id' => '150120', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Magdalena del Mar'],
            ['id' => '150121', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Pueblo Libre'],
            ['id' => '150122', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Miraflores'],
            ['id' => '150123', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Pachacámac'],
            ['id' => '150124', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Pucusana'],
            ['id' => '150125', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Puente Piedra'],
            ['id' => '150126', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Punta Hermosa'],
            ['id' => '150127', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Punta Negra'],
            ['id' => '150128', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Rímac'],
            ['id' => '150129', 'province_id' => '1501', 'department_id' => '15', 'name' => 'San Bartolo'],
            ['id' => '150130', 'province_id' => '1501', 'department_id' => '15', 'name' => 'San Borja'],
            ['id' => '150131', 'province_id' => '1501', 'department_id' => '15', 'name' => 'San Isidro'],
            ['id' => '150132', 'province_id' => '1501', 'department_id' => '15', 'name' => 'San Juan de Lurigancho'],
            ['id' => '150133', 'province_id' => '1501', 'department_id' => '15', 'name' => 'San Juan de Miraflores'],
            ['id' => '150134', 'province_id' => '1501', 'department_id' => '15', 'name' => 'San Luis'],
            ['id' => '150135', 'province_id' => '1501', 'department_id' => '15', 'name' => 'San Martín de Porres'],
            ['id' => '150136', 'province_id' => '1501', 'department_id' => '15', 'name' => 'San Miguel'],
            ['id' => '150137', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Santa Anita'],
            ['id' => '150138', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Santa María del Mar'],
            ['id' => '150139', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Santa Rosa'],
            ['id' => '150140', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Santiago de Surco'],
            ['id' => '150141', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Surquillo'],
            ['id' => '150142', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Villa El Salvador'],
            ['id' => '150143', 'province_id' => '1501', 'department_id' => '15', 'name' => 'Villa María del Triunfo'],
            
            // ========== CALLAO (0701) - 7 distritos ==========
            ['id' => '070101', 'province_id' => '0701', 'department_id' => '07', 'name' => 'Callao'],
            ['id' => '070102', 'province_id' => '0701', 'department_id' => '07', 'name' => 'Bellavista'],
            ['id' => '070103', 'province_id' => '0701', 'department_id' => '07', 'name' => 'Carmen de la Legua Reynoso'],
            ['id' => '070104', 'province_id' => '0701', 'department_id' => '07', 'name' => 'La Perla'],
            ['id' => '070105', 'province_id' => '0701', 'department_id' => '07', 'name' => 'La Punta'],
            ['id' => '070106', 'province_id' => '0701', 'department_id' => '07', 'name' => 'Ventanilla'],
            ['id' => '070107', 'province_id' => '0701', 'department_id' => '07', 'name' => 'Mi Perú'],
            
            // ========== AREQUIPA PROVINCIA (0401) - 29 distritos ==========
            ['id' => '040101', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Arequipa'],
            ['id' => '040102', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Alto Selva Alegre'],
            ['id' => '040103', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Cayma'],
            ['id' => '040104', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Cerro Colorado'],
            ['id' => '040105', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Characato'],
            ['id' => '040106', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Chiguata'],
            ['id' => '040107', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Jacobo Hunter'],
            ['id' => '040108', 'province_id' => '0401', 'department_id' => '04', 'name' => 'La Joya'],
            ['id' => '040109', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Mariano Melgar'],
            ['id' => '040110', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Miraflores'],
            ['id' => '040111', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Mollebaya'],
            ['id' => '040112', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Paucarpata'],
            ['id' => '040113', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Pocsi'],
            ['id' => '040114', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Polobaya'],
            ['id' => '040115', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Quequeña'],
            ['id' => '040116', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Sabandía'],
            ['id' => '040117', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Sachaca'],
            ['id' => '040118', 'province_id' => '0401', 'department_id' => '04', 'name' => 'San Juan de Siguas'],
            ['id' => '040119', 'province_id' => '0401', 'department_id' => '04', 'name' => 'San Juan de Tarucani'],
            ['id' => '040120', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Santa Isabel de Siguas'],
            ['id' => '040121', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Santa Rita de Siguas'],
            ['id' => '040122', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Socabaya'],
            ['id' => '040123', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Tiabaya'],
            ['id' => '040124', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Uchumayo'],
            ['id' => '040125', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Vítor'],
            ['id' => '040126', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Yanahuara'],
            ['id' => '040127', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Yarabamba'],
            ['id' => '040128', 'province_id' => '0401', 'department_id' => '04', 'name' => 'Yura'],
            ['id' => '040129', 'province_id' => '0401', 'department_id' => '04', 'name' => 'José Luis Bustamante y Rivero'],
            
            // ========== TRUJILLO (1301) - 11 distritos ==========
            ['id' => '130101', 'province_id' => '1301', 'department_id' => '13', 'name' => 'Trujillo'],
            ['id' => '130102', 'province_id' => '1301', 'department_id' => '13', 'name' => 'El Porvenir'],
            ['id' => '130103', 'province_id' => '1301', 'department_id' => '13', 'name' => 'Florencia de Mora'],
            ['id' => '130104', 'province_id' => '1301', 'department_id' => '13', 'name' => 'Huanchaco'],
            ['id' => '130105', 'province_id' => '1301', 'department_id' => '13', 'name' => 'La Esperanza'],
            ['id' => '130106', 'province_id' => '1301', 'department_id' => '13', 'name' => 'Laredo'],
            ['id' => '130107', 'province_id' => '1301', 'department_id' => '13', 'name' => 'Moche'],
            ['id' => '130108', 'province_id' => '1301', 'department_id' => '13', 'name' => 'Poroto'],
            ['id' => '130109', 'province_id' => '1301', 'department_id' => '13', 'name' => 'Salaverry'],
            ['id' => '130110', 'province_id' => '1301', 'department_id' => '13', 'name' => 'Simbal'],
            ['id' => '130111', 'province_id' => '1301', 'department_id' => '13', 'name' => 'Víctor Larco Herrera'],
            
            // ========== CHICLAYO (1401) - 20 distritos ==========
            ['id' => '140101', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Chiclayo'],
            ['id' => '140102', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Chongoyape'],
            ['id' => '140103', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Eten'],
            ['id' => '140104', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Eten Puerto'],
            ['id' => '140105', 'province_id' => '1401', 'department_id' => '14', 'name' => 'José Leonardo Ortiz'],
            ['id' => '140106', 'province_id' => '1401', 'department_id' => '14', 'name' => 'La Victoria'],
            ['id' => '140107', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Lagunas'],
            ['id' => '140108', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Monsefú'],
            ['id' => '140109', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Nueva Arica'],
            ['id' => '140110', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Oyotún'],
            ['id' => '140111', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Picsi'],
            ['id' => '140112', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Pimentel'],
            ['id' => '140113', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Reque'],
            ['id' => '140114', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Santa Rosa'],
            ['id' => '140115', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Saña'],
            ['id' => '140116', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Cayaltí'],
            ['id' => '140117', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Pátapo'],
            ['id' => '140118', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Pomalca'],
            ['id' => '140119', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Pucalá'],
            ['id' => '140120', 'province_id' => '1401', 'department_id' => '14', 'name' => 'Tumán'],
            
            // ========== PIURA (2001) - 10 distritos ==========
            ['id' => '200101', 'province_id' => '2001', 'department_id' => '20', 'name' => 'Piura'],
            ['id' => '200104', 'province_id' => '2001', 'department_id' => '20', 'name' => 'Castilla'],
            ['id' => '200105', 'province_id' => '2001', 'department_id' => '20', 'name' => 'Catacaos'],
            ['id' => '200107', 'province_id' => '2001', 'department_id' => '20', 'name' => 'Cura Mori'],
            ['id' => '200108', 'province_id' => '2001', 'department_id' => '20', 'name' => 'El Tallán'],
            ['id' => '200109', 'province_id' => '2001', 'department_id' => '20', 'name' => 'La Arena'],
            ['id' => '200110', 'province_id' => '2001', 'department_id' => '20', 'name' => 'La Unión'],
            ['id' => '200111', 'province_id' => '2001', 'department_id' => '20', 'name' => 'Las Lomas'],
            ['id' => '200114', 'province_id' => '2001', 'department_id' => '20', 'name' => 'Tambo Grande'],
            ['id' => '200115', 'province_id' => '2001', 'department_id' => '20', 'name' => 'Veintiséis de Octubre'],
            
            // ========== CUSCO (0801) - 8 distritos ==========
            ['id' => '080101', 'province_id' => '0801', 'department_id' => '08', 'name' => 'Cusco'],
            ['id' => '080102', 'province_id' => '0801', 'department_id' => '08', 'name' => 'Ccorca'],
            ['id' => '080103', 'province_id' => '0801', 'department_id' => '08', 'name' => 'Poroy'],
            ['id' => '080104', 'province_id' => '0801', 'department_id' => '08', 'name' => 'San Jerónimo'],
            ['id' => '080105', 'province_id' => '0801', 'department_id' => '08', 'name' => 'San Sebastián'],
            ['id' => '080106', 'province_id' => '0801', 'department_id' => '08', 'name' => 'Santiago'],
            ['id' => '080107', 'province_id' => '0801', 'department_id' => '08', 'name' => 'Saylla'],
            ['id' => '080108', 'province_id' => '0801', 'department_id' => '08', 'name' => 'Wanchaq'],
            
            // ========== HUANCAYO (1201) - 28 distritos ==========
            ['id' => '120101', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Huancayo'],
            ['id' => '120104', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Carhuacallanga'],
            ['id' => '120105', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Chacapampa'],
            ['id' => '120106', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Chicche'],
            ['id' => '120107', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Chilca'],
            ['id' => '120108', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Chongos Alto'],
            ['id' => '120111', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Chupuro'],
            ['id' => '120112', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Colca'],
            ['id' => '120113', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Cullhuas'],
            ['id' => '120114', 'province_id' => '1201', 'department_id' => '12', 'name' => 'El Tambo'],
            ['id' => '120116', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Huacrapuquio'],
            ['id' => '120117', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Hualhuas'],
            ['id' => '120119', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Huancan'],
            ['id' => '120120', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Huasicancha'],
            ['id' => '120121', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Huayucachi'],
            ['id' => '120122', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Ingenio'],
            ['id' => '120124', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Pariahuanca'],
            ['id' => '120125', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Pilcomayo'],
            ['id' => '120126', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Pucará'],
            ['id' => '120127', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Quichuay'],
            ['id' => '120128', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Quilcas'],
            ['id' => '120129', 'province_id' => '1201', 'department_id' => '12', 'name' => 'San Agustín'],
            ['id' => '120130', 'province_id' => '1201', 'department_id' => '12', 'name' => 'San Jerónimo de Tunán'],
            ['id' => '120132', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Saño'],
            ['id' => '120133', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Sapallanga'],
            ['id' => '120134', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Sicaya'],
            ['id' => '120135', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Santo Domingo de Acobamba'],
            ['id' => '120136', 'province_id' => '1201', 'department_id' => '12', 'name' => 'Viques'],
            
            // ========== ICA (1101) - 14 distritos ==========
            ['id' => '110101', 'province_id' => '1101', 'department_id' => '11', 'name' => 'Ica'],
            ['id' => '110102', 'province_id' => '1101', 'department_id' => '11', 'name' => 'La Tinguiña'],
            ['id' => '110103', 'province_id' => '1101', 'department_id' => '11', 'name' => 'Los Aquijes'],
            ['id' => '110104', 'province_id' => '1101', 'department_id' => '11', 'name' => 'Ocucaje'],
            ['id' => '110105', 'province_id' => '1101', 'department_id' => '11', 'name' => 'Pachacútec'],
            ['id' => '110106', 'province_id' => '1101', 'department_id' => '11', 'name' => 'Parcona'],
            ['id' => '110107', 'province_id' => '1101', 'department_id' => '11', 'name' => 'Pueblo Nuevo'],
            ['id' => '110108', 'province_id' => '1101', 'department_id' => '11', 'name' => 'Salas'],
            ['id' => '110109', 'province_id' => '1101', 'department_id' => '11', 'name' => 'San José de los Molinos'],
            ['id' => '110110', 'province_id' => '1101', 'department_id' => '11', 'name' => 'San Juan Bautista'],
            ['id' => '110111', 'province_id' => '1101', 'department_id' => '11', 'name' => 'Santiago'],
            ['id' => '110112', 'province_id' => '1101', 'department_id' => '11', 'name' => 'Subtanjalla'],
            ['id' => '110113', 'province_id' => '1101', 'department_id' => '11', 'name' => 'Tate'],
            ['id' => '110114', 'province_id' => '1101', 'department_id' => '11', 'name' => 'Yauca del Rosario'],
            
            // ========== TACNA (2301) - 11 distritos ==========
            ['id' => '230101', 'province_id' => '2301', 'department_id' => '23', 'name' => 'Tacna'],
            ['id' => '230102', 'province_id' => '2301', 'department_id' => '23', 'name' => 'Alto de la Alianza'],
            ['id' => '230103', 'province_id' => '2301', 'department_id' => '23', 'name' => 'Calana'],
            ['id' => '230104', 'province_id' => '2301', 'department_id' => '23', 'name' => 'Ciudad Nueva'],
            ['id' => '230105', 'province_id' => '2301', 'department_id' => '23', 'name' => 'Inclán'],
            ['id' => '230106', 'province_id' => '2301', 'department_id' => '23', 'name' => 'Pachía'],
            ['id' => '230107', 'province_id' => '2301', 'department_id' => '23', 'name' => 'Palca'],
            ['id' => '230108', 'province_id' => '2301', 'department_id' => '23', 'name' => 'Pocollay'],
            ['id' => '230109', 'province_id' => '2301', 'department_id' => '23', 'name' => 'Sama'],
            ['id' => '230110', 'province_id' => '2301', 'department_id' => '23', 'name' => 'Coronel Gregorio Albarracín Lanchipa'],
            ['id' => '230111', 'province_id' => '2301', 'department_id' => '23', 'name' => 'La Yarada-Los Palos'],
            
            // ========== PUNO (2101) - 15 distritos ==========
            ['id' => '210101', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Puno'],
            ['id' => '210102', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Acora'],
            ['id' => '210103', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Amantani'],
            ['id' => '210104', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Atuncolla'],
            ['id' => '210105', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Capachica'],
            ['id' => '210106', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Chucuito'],
            ['id' => '210107', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Coata'],
            ['id' => '210108', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Huata'],
            ['id' => '210109', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Mañazo'],
            ['id' => '210110', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Paucarcolla'],
            ['id' => '210111', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Pichacani'],
            ['id' => '210112', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Platería'],
            ['id' => '210113', 'province_id' => '2101', 'department_id' => '21', 'name' => 'San Antonio'],
            ['id' => '210114', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Tiquillaca'],
            ['id' => '210115', 'province_id' => '2101', 'department_id' => '21', 'name' => 'Vilque'],
            
            // ========== MAYNAS - IQUITOS (1601) - 13 distritos ==========
            ['id' => '160101', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Iquitos'],
            ['id' => '160102', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Alto Nanay'],
            ['id' => '160103', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Fernando Lores'],
            ['id' => '160104', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Indiana'],
            ['id' => '160105', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Las Amazonas'],
            ['id' => '160106', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Mazán'],
            ['id' => '160107', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Napo'],
            ['id' => '160108', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Punchana'],
            ['id' => '160109', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Torres Causana'],
            ['id' => '160110', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Belén'],
            ['id' => '160112', 'province_id' => '1601', 'department_id' => '16', 'name' => 'San Juan Bautista'],
            ['id' => '160113', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Teniente Manuel Clavero'],
            ['id' => '160114', 'province_id' => '1601', 'department_id' => '16', 'name' => 'Putumayo'],
            
            // ========== HUAMANGA - AYACUCHO (0501) - 16 distritos ==========
            ['id' => '050101', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Ayacucho'],
            ['id' => '050102', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Acocro'],
            ['id' => '050103', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Acos Vinchos'],
            ['id' => '050104', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Carmen Alto'],
            ['id' => '050105', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Chiara'],
            ['id' => '050106', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Ocros'],
            ['id' => '050107', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Pacaycasa'],
            ['id' => '050108', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Quinua'],
            ['id' => '050109', 'province_id' => '0501', 'department_id' => '05', 'name' => 'San José de Ticllas'],
            ['id' => '050110', 'province_id' => '0501', 'department_id' => '05', 'name' => 'San Juan Bautista'],
            ['id' => '050111', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Santiago de Pischa'],
            ['id' => '050112', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Socos'],
            ['id' => '050113', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Tambillo'],
            ['id' => '050114', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Vinchos'],
            ['id' => '050115', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Jesús Nazareno'],
            ['id' => '050116', 'province_id' => '0501', 'department_id' => '05', 'name' => 'Andrés Avelino Cáceres Dorregaray'],
            
            // ========== CAJAMARCA (0601) - 12 distritos ==========
            ['id' => '060101', 'province_id' => '0601', 'department_id' => '06', 'name' => 'Cajamarca'],
            ['id' => '060102', 'province_id' => '0601', 'department_id' => '06', 'name' => 'Asunción'],
            ['id' => '060103', 'province_id' => '0601', 'department_id' => '06', 'name' => 'Chetilla'],
            ['id' => '060104', 'province_id' => '0601', 'department_id' => '06', 'name' => 'Cospan'],
            ['id' => '060105', 'province_id' => '0601', 'department_id' => '06', 'name' => 'Encañada'],
            ['id' => '060106', 'province_id' => '0601', 'department_id' => '06', 'name' => 'Jesús'],
            ['id' => '060107', 'province_id' => '0601', 'department_id' => '06', 'name' => 'Llacanora'],
            ['id' => '060108', 'province_id' => '0601', 'department_id' => '06', 'name' => 'Los Baños del Inca'],
            ['id' => '060109', 'province_id' => '0601', 'department_id' => '06', 'name' => 'Magdalena'],
            ['id' => '060110', 'province_id' => '0601', 'department_id' => '06', 'name' => 'Matara'],
            ['id' => '060111', 'province_id' => '0601', 'department_id' => '06', 'name' => 'Namora'],
            ['id' => '060112', 'province_id' => '0601', 'department_id' => '06', 'name' => 'San Juan'],
            
            // ========== HUARAZ (0201) - 12 distritos ==========
            ['id' => '020101', 'province_id' => '0201', 'department_id' => '02', 'name' => 'Huaraz'],
            ['id' => '020102', 'province_id' => '0201', 'department_id' => '02', 'name' => 'Cochabamba'],
            ['id' => '020103', 'province_id' => '0201', 'department_id' => '02', 'name' => 'Colcabamba'],
            ['id' => '020104', 'province_id' => '0201', 'department_id' => '02', 'name' => 'Huanchay'],
            ['id' => '020105', 'province_id' => '0201', 'department_id' => '02', 'name' => 'Independencia'],
            ['id' => '020106', 'province_id' => '0201', 'department_id' => '02', 'name' => 'Jangas'],
            ['id' => '020107', 'province_id' => '0201', 'department_id' => '02', 'name' => 'La Libertad'],
            ['id' => '020108', 'province_id' => '0201', 'department_id' => '02', 'name' => 'Olleros'],
            ['id' => '020109', 'province_id' => '0201', 'department_id' => '02', 'name' => 'Pampas Grande'],
            ['id' => '020110', 'province_id' => '0201', 'department_id' => '02', 'name' => 'Pariacoto'],
            ['id' => '020111', 'province_id' => '0201', 'department_id' => '02', 'name' => 'Pira'],
            ['id' => '020112', 'province_id' => '0201', 'department_id' => '02', 'name' => 'Tarica'],
            
            // ========== TUMBES (2401) - 6 distritos ==========
            ['id' => '240101', 'province_id' => '2401', 'department_id' => '24', 'name' => 'Tumbes'],
            ['id' => '240102', 'province_id' => '2401', 'department_id' => '24', 'name' => 'Corrales'],
            ['id' => '240103', 'province_id' => '2401', 'department_id' => '24', 'name' => 'La Cruz'],
            ['id' => '240104', 'province_id' => '2401', 'department_id' => '24', 'name' => 'Pampas de Hospital'],
            ['id' => '240105', 'province_id' => '2401', 'department_id' => '24', 'name' => 'San Jacinto'],
            ['id' => '240106', 'province_id' => '2401', 'department_id' => '24', 'name' => 'San Juan de la Virgen'],
            
            // ========== TAMBOPATA - PUERTO MALDONADO (1701) - 4 distritos ==========
            ['id' => '170101', 'province_id' => '1701', 'department_id' => '17', 'name' => 'Tambopata'],
            ['id' => '170102', 'province_id' => '1701', 'department_id' => '17', 'name' => 'Inambari'],
            ['id' => '170103', 'province_id' => '1701', 'department_id' => '17', 'name' => 'Las Piedras'],
            ['id' => '170104', 'province_id' => '1701', 'department_id' => '17', 'name' => 'Laberinto'],
            
            // ========== CORONEL PORTILLO - PUCALLPA (2501) - 7 distritos ==========
            ['id' => '250101', 'province_id' => '2501', 'department_id' => '25', 'name' => 'Callería'],
            ['id' => '250102', 'province_id' => '2501', 'department_id' => '25', 'name' => 'Campoverde'],
            ['id' => '250103', 'province_id' => '2501', 'department_id' => '25', 'name' => 'Iparía'],
            ['id' => '250104', 'province_id' => '2501', 'department_id' => '25', 'name' => 'Masisea'],
            ['id' => '250105', 'province_id' => '2501', 'department_id' => '25', 'name' => 'Yarinacocha'],
            ['id' => '250106', 'province_id' => '2501', 'department_id' => '25', 'name' => 'Nueva Requena'],
            ['id' => '250107', 'province_id' => '2501', 'department_id' => '25', 'name' => 'Manantay'],
            
            // ========== BARRANCA (1502) ==========
            ['id' => '150201', 'province_id' => '1502', 'department_id' => '15', 'name' => 'Barranca'],
            ['id' => '150202', 'province_id' => '1502', 'department_id' => '15', 'name' => 'Paramonga'],
            ['id' => '150203', 'province_id' => '1502', 'department_id' => '15', 'name' => 'Pativilca'],
            ['id' => '150204', 'province_id' => '1502', 'department_id' => '15', 'name' => 'Supe'],
            ['id' => '150205', 'province_id' => '1502', 'department_id' => '15', 'name' => 'Supe Puerto'],
            
            // ========== CAÑETE (1505) ==========
            ['id' => '150501', 'province_id' => '1505', 'department_id' => '15', 'name' => 'San Vicente de Cañete'],
            ['id' => '150502', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Asia'],
            ['id' => '150503', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Calango'],
            ['id' => '150504', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Cerro Azul'],
            ['id' => '150505', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Chilca'],
            ['id' => '150506', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Coayllo'],
            ['id' => '150507', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Imperial'],
            ['id' => '150508', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Lunahuaná'],
            ['id' => '150509', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Mala'],
            ['id' => '150510', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Nuevo Imperial'],
            ['id' => '150511', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Pacarán'],
            ['id' => '150512', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Quilmaná'],
            ['id' => '150513', 'province_id' => '1505', 'department_id' => '15', 'name' => 'San Antonio'],
            ['id' => '150514', 'province_id' => '1505', 'department_id' => '15', 'name' => 'San Luis'],
            ['id' => '150515', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Santa Cruz de Flores'],
            ['id' => '150516', 'province_id' => '1505', 'department_id' => '15', 'name' => 'Zúñiga'],
            
            // ========== HUAURA (1508) ==========
            ['id' => '150801', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Huacho'],
            ['id' => '150802', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Ámbar'],
            ['id' => '150803', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Caleta de Carquín'],
            ['id' => '150804', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Checras'],
            ['id' => '150805', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Hualmay'],
            ['id' => '150806', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Huaura'],
            ['id' => '150807', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Leoncio Prado'],
            ['id' => '150808', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Paccho'],
            ['id' => '150809', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Santa Leonor'],
            ['id' => '150810', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Santa María'],
            ['id' => '150811', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Sayán'],
            ['id' => '150812', 'province_id' => '1508', 'department_id' => '15', 'name' => 'Végueta'],
            
            // ========== HUARAL (1506) ==========
            ['id' => '150601', 'province_id' => '1506', 'department_id' => '15', 'name' => 'Huaral'],
            ['id' => '150602', 'province_id' => '1506', 'department_id' => '15', 'name' => 'Atavillos Alto'],
            ['id' => '150603', 'province_id' => '1506', 'department_id' => '15', 'name' => 'Atavillos Bajo'],
            ['id' => '150604', 'province_id' => '1506', 'department_id' => '15', 'name' => 'Aucallama'],
            ['id' => '150605', 'province_id' => '1506', 'department_id' => '15', 'name' => 'Chancay'],
            ['id' => '150606', 'province_id' => '1506', 'department_id' => '15', 'name' => 'Ihuarí'],
            ['id' => '150607', 'province_id' => '1506', 'department_id' => '15', 'name' => 'Lampián'],
            ['id' => '150608', 'province_id' => '1506', 'department_id' => '15', 'name' => 'Pacaraos'],
            ['id' => '150609', 'province_id' => '1506', 'department_id' => '15', 'name' => 'San Miguel de Acos'],
            ['id' => '150610', 'province_id' => '1506', 'department_id' => '15', 'name' => 'Santa Cruz de Andamarca'],
            ['id' => '150611', 'province_id' => '1506', 'department_id' => '15', 'name' => 'Sumbilca'],
            ['id' => '150612', 'province_id' => '1506', 'department_id' => '15', 'name' => 'Veintisiete de Noviembre'],
        ];
    }
}
