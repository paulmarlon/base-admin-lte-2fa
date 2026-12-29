<?php

namespace Database\Seeders;

use App\Models\InstitutionSetting;
use Illuminate\Database\Seeder;

class InstitutionSettingSeeder extends Seeder
{
    public function run(): void
    {
        InstitutionSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'name' => 'Institución Base',
                'description' => 'Configuración institucional por defecto.',
                'legal_identifier' => null,
                'legal_identifier_type' => null,
                'address' => null,
                'phone' => null,
                'email' => null,
                'website' => null,
                'logo' => null,
                'latitude' => -16.4955000,
                'longitude' => -68.1336000,
            ]
        );
    }
}
