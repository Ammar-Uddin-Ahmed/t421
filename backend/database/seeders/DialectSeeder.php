<?php

namespace Database\Seeders;

use App\Models\Dialect;
use Illuminate\Database\Seeder;

/** Spoken Arabic accents offered for course tagging and learner preference. */
class DialectSeeder extends Seeder
{
    public function run(): void
    {
        $dialects = [
            ['msa', 'Modern Standard Arabic', 'العربية الفصحى', 'Pan-Arab', 'عموم العالم العربي'],
            ['saudi-najdi', 'Saudi (Najdi)', 'السعودية (نجدية)', 'Riyadh and central Arabia', 'الرياض ووسط الجزيرة'],
            ['saudi-hijazi', 'Saudi (Hijazi)', 'السعودية (حجازية)', 'Makkah, Madinah, Jeddah', 'مكة والمدينة وجدة'],
            ['gulf', 'Gulf (Khaleeji)', 'الخليجية', 'UAE, Kuwait, Qatar, Bahrain, Oman', 'الإمارات والكويت وقطر والبحرين وعمان'],
            ['egyptian', 'Egyptian', 'المصرية', 'Egypt', 'مصر'],
            ['levantine', 'Levantine', 'الشامية', 'Syria, Lebanon, Jordan, Palestine', 'سوريا ولبنان والأردن وفلسطين'],
            ['iraqi', 'Iraqi', 'العراقية', 'Iraq', 'العراق'],
            ['maghrebi', 'Maghrebi', 'المغاربية', 'Morocco, Algeria, Tunisia, Libya', 'المغرب والجزائر وتونس وليبيا'],
            ['sudanese', 'Sudanese', 'السودانية', 'Sudan', 'السودان'],
        ];

        foreach ($dialects as $sort => [$code, $nameEn, $nameAr, $regionEn, $regionAr]) {
            Dialect::updateOrCreate(['code' => $code], [
                'name_en' => $nameEn, 'name_ar' => $nameAr,
                'region_en' => $regionEn, 'region_ar' => $regionAr,
                'sort' => $sort, 'is_active' => true,
            ]);
        }
    }
}
