<?php

namespace Database\Seeders;

use App\Models\Industry;
use App\Models\PresetOption;
use Illuminate\Database\Seeder;

class PresetOptionSeeder extends Seeder
{
    public function run(): void
    {
        $ind = Industry::pluck('id', 'slug');

        $positions = [
            // Ugostiteljstvo
            ['name_sr' => 'Konobar',        'name_en' => 'Waiter',               'industry' => 'hospitality'],
            ['name_sr' => 'Šanker',         'name_en' => 'Bartender',            'industry' => 'hospitality'],
            ['name_sr' => 'Kuvar',          'name_en' => 'Cook',                 'industry' => 'hospitality'],
            ['name_sr' => 'Pomoćni kuvar',  'name_en' => 'Sous Chef',            'industry' => 'hospitality'],
            ['name_sr' => 'Sobarica',       'name_en' => 'Room Attendant',       'industry' => 'hospitality'],
            ['name_sr' => 'Recepcioner',    'name_en' => 'Receptionist',         'industry' => 'hospitality'],
            ['name_sr' => 'Higijeničar',    'name_en' => 'Hygiene Worker',       'industry' => 'hospitality'],

            // Građevina
            ['name_sr' => 'Radnik na gradilištu', 'name_en' => 'Construction Worker', 'industry' => 'construction'],
            ['name_sr' => 'Zidar',           'name_en' => 'Mason',               'industry' => 'construction'],
            ['name_sr' => 'Tesar',           'name_en' => 'Carpenter',           'industry' => 'construction'],
            ['name_sr' => 'Armirač',         'name_en' => 'Rebar Worker',        'industry' => 'construction'],
            ['name_sr' => 'Električar',      'name_en' => 'Electrician',         'industry' => 'construction'],
            ['name_sr' => 'Vodoinstalater',  'name_en' => 'Plumber',             'industry' => 'construction'],

            // Logistika
            ['name_sr' => 'Vozač',           'name_en' => 'Driver',              'industry' => 'logistics'],
            ['name_sr' => 'Viličarista',     'name_en' => 'Forklift Operator',   'industry' => 'logistics'],
            ['name_sr' => 'Magacioner',      'name_en' => 'Warehouse Worker',    'industry' => 'logistics'],
            ['name_sr' => 'Komisionista',    'name_en' => 'Picker/Packer',       'industry' => 'logistics'],
            ['name_sr' => 'Kurir',           'name_en' => 'Courier',             'industry' => 'logistics'],

            // Proizvodnja
            ['name_sr' => 'Operater na mašini',  'name_en' => 'Machine Operator',    'industry' => 'manufacturing'],
            ['name_sr' => 'Radnik u proizvodnji','name_en' => 'Production Worker',   'industry' => 'manufacturing'],
            ['name_sr' => 'Kontrolor kvaliteta', 'name_en' => 'Quality Inspector',   'industry' => 'manufacturing'],
            ['name_sr' => 'Zavarivač',           'name_en' => 'Welder',              'industry' => 'manufacturing'],
            ['name_sr' => 'CNC operater',        'name_en' => 'CNC Operator',        'industry' => 'manufacturing'],

            // Održavanje
            ['name_sr' => 'Čistač',          'name_en' => 'Cleaner',             'industry' => 'maintenance'],
            ['name_sr' => 'Serviser',        'name_en' => 'Maintenance Tech',    'industry' => 'maintenance'],
            ['name_sr' => 'Mehaničar',       'name_en' => 'Mechanic',            'industry' => 'maintenance'],
            ['name_sr' => 'Klima tehničar',  'name_en' => 'HVAC Technician',     'industry' => 'maintenance'],
        ];

        foreach ($positions as $pos) {
            PresetOption::updateOrCreate(
                ['type' => 'position', 'name_sr' => $pos['name_sr']],
                [
                    'name_en'     => $pos['name_en'],
                    'industry_id' => $ind[$pos['industry']] ?? null,
                ]
            );
        }

        $other = [
            ['type' => 'working_hours', 'name_sr' => 'Smenski rad',     'name_en' => 'Shift work'],
            ['type' => 'working_hours', 'name_sr' => 'Prva smena',      'name_en' => 'First shift'],
            ['type' => 'working_hours', 'name_sr' => 'Druga smena',     'name_en' => 'Second shift'],
            ['type' => 'working_hours', 'name_sr' => 'Noćni rad',       'name_en' => 'Night work'],
            ['type' => 'working_hours', 'name_sr' => 'Fleksibilno',     'name_en' => 'Flexible'],

            ['type' => 'benefit', 'name_sr' => 'Plaćen prevoz',         'name_en' => 'Paid transport'],
            ['type' => 'benefit', 'name_sr' => 'Bonus na učinak',       'name_en' => 'Performance bonus'],
            ['type' => 'benefit', 'name_sr' => 'Slobodan vikend',       'name_en' => 'Weekend off'],
            ['type' => 'benefit', 'name_sr' => 'Plaćena obuka',         'name_en' => 'Paid training'],
            ['type' => 'benefit', 'name_sr' => 'Tim-bilding aktivnosti','name_en' => 'Team-building activities'],
            ['type' => 'benefit', 'name_sr' => 'Privatno zdravstveno',  'name_en' => 'Private healthcare'],
        ];

        foreach ($other as $opt) {
            PresetOption::firstOrCreate(
                ['type' => $opt['type'], 'name_sr' => $opt['name_sr']],
                ['name_en' => $opt['name_en']]
            );
        }
    }
}
