<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\TeamAboutSetting;
use App\Models\TeamDesignation;
use Illuminate\Database\Seeder;

class TeamManagementSeeder extends Seeder
{
    public function run(): void
    {
        if (Setting::where('key', 'team_management_initialized')->exists()) {
            return;
        }
        foreach ([
            ['Chairman', 'চেয়ারম্যান', 'leadership', 10],
            ['Chief Executive Officer (CEO)', 'প্রধান নির্বাহী কর্মকর্তা (সিইও)', 'executive', 20],
            ['Chief Financial Officer (CFO)', 'প্রধান অর্থ কর্মকর্তা (সিএফও)', 'executive', 30],
            ['Chief Technology Officer (CTO)', 'প্রধান প্রযুক্তি কর্মকর্তা (সিটিও)', 'executive', 40],
            ['Business Development Executive', 'বিজনেস ডেভেলপমেন্ট এক্সিকিউটিভ', 'team', 50],
        ] as [$name, $bn, $section, $order]) {
            TeamDesignation::firstOrCreate(['name' => $name], ['name_bn' => $bn, 'section' => $section, 'sort_order' => $order]);
        }
        TeamAboutSetting::firstOrCreate(['id' => 1], [
            'intro' => 'Asian Health Connect helps patients and their families coordinate medical appointments and travel support, with clear communication at every step.',
            'intro_bn' => 'এশিয়ান হেলথ কানেক্ট রোগী ও তাঁদের পরিবারকে চিকিৎসার অ্যাপয়েন্টমেন্ট এবং ভ্রমণ সহায়তার সমন্বয়ে সাহায্য করে। প্রতিটি ধাপে স্পষ্ট যোগাযোগই আমাদের অঙ্গীকার।',
            'mission' => 'To make medical travel coordination simpler, more personal and easier to understand.',
            'mission_bn' => 'চিকিৎসার জন্য ভ্রমণের সমন্বয়কে আরও সহজ, আন্তরিক ও বোধগম্য করে তোলা।',
            'vision' => 'A more connected care journey for patients and their families.',
            'vision_bn' => 'রোগী ও তাঁদের পরিবারের জন্য সমন্বিত চিকিৎসা-যাত্রা।',
        ]);
        Setting::firstOrCreate(['key' => 'team_management_initialized'], ['value' => '1']);
    }
}
