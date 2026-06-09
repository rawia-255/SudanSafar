<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;

class StateController extends Controller
{
    /**
     * GET /api/v1/states
     * Returns all Sudanese states for the search form dropdowns
     */
    public function index()
    {
        $states = [
            ['id' => 1,  'name_ar' => 'الخرطوم',                    'name_en' => 'Khartoum'],
            ['id' => 2,  'name_ar' => 'الجزيرة (ود مدني)',          'name_en' => 'Al Jazirah (Wad Madani)'],
            ['id' => 3,  'name_ar' => 'البحر الأحمر (بورتسودان)',   'name_en' => 'Red Sea (Port Sudan)'],
            ['id' => 4,  'name_ar' => 'الشمالية (دنقلا)',            'name_en' => 'Northern (Dongola)'],
            ['id' => 5,  'name_ar' => 'نهر النيل (عطبرة)',           'name_en' => 'River Nile (Atbara)'],
            ['id' => 6,  'name_ar' => 'القضارف',                     'name_en' => 'Gedaref'],
            ['id' => 7,  'name_ar' => 'كسلا',                        'name_en' => 'Kassala'],
            ['id' => 8,  'name_ar' => 'سنار',                        'name_en' => 'Sennar'],
            ['id' => 9,  'name_ar' => 'النيل الأبيض (كوستي)',        'name_en' => 'White Nile (Kosti)'],
            ['id' => 10, 'name_ar' => 'النيل الأزرق (الدمازين)',     'name_en' => 'Blue Nile (Ad-Damazin)'],
            ['id' => 11, 'name_ar' => 'شمال كردفان (الأبيض)',        'name_en' => 'North Kordofan (El Obeid)'],
            ['id' => 12, 'name_ar' => 'جنوب كردفان (كادوقلي)',       'name_en' => 'South Kordofan (Kadugli)'],
            ['id' => 13, 'name_ar' => 'غرب كردفان (الفولة)',         'name_en' => 'West Kordofan (Al-Fula)'],
            ['id' => 14, 'name_ar' => 'شمال دارفور (الفاشر)',        'name_en' => 'North Darfur (El Fasher)'],
            ['id' => 15, 'name_ar' => 'جنوب دارفور (نيالا)',         'name_en' => 'South Darfur (Nyala)'],
            ['id' => 16, 'name_ar' => 'شرق دارفور (الضعين)',         'name_en' => 'East Darfur (Ed Daein)'],
            ['id' => 17, 'name_ar' => 'غرب دارفور (الجنينة)',        'name_en' => 'West Darfur (Al Junaynah)'],
            ['id' => 18, 'name_ar' => 'وسط دارفور (زالنجي)',         'name_en' => 'Central Darfur (Zalingei)'],
        ];

        return response()->json([
            'status' => true,
            'data'   => $states,
        ]);
    }
}
