<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE TABLE countries (
          id   smallint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          iso2 char(2) NOT NULL UNIQUE,
          name jsonb NOT NULL
        );
        CREATE TABLE provinces (
          id         smallint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          country_id smallint NOT NULL REFERENCES countries(id),
          code       varchar(8) NOT NULL UNIQUE,
          name       jsonb NOT NULL,
          is_active  boolean NOT NULL DEFAULT true,
          sort_order smallint NOT NULL DEFAULT 0
        );
        CREATE TABLE districts (
          id          integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          province_id smallint NOT NULL REFERENCES provinces(id),
          name        jsonb NOT NULL,
          is_active   boolean NOT NULL DEFAULT true
        );
        CREATE INDEX districts_province_idx ON districts (province_id);
        CREATE TABLE neighborhoods (
          id          integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          district_id integer NOT NULL REFERENCES districts(id),
          name        jsonb NOT NULL
        );
        CREATE INDEX neighborhoods_district_idx ON neighborhoods (district_id);
        SQL);

        // Reference data: the 34 provinces (ISO 3166-2:AF). Pashto and Dari spellings
        // must be reviewed by a native speaker before launch (DEVELOPMENT_STATUS.md).
        DB::table('countries')->insert(['iso2' => 'AF', 'name' => json_encode(['ps' => 'افغانستان', 'fa' => 'افغانستان', 'en' => 'Afghanistan'], JSON_UNESCAPED_UNICODE)]);
        $countryId = DB::table('countries')->where('iso2', 'AF')->value('id');

        $provinces = [
            ['AF-KAB', 'کابل', 'کابل', 'Kabul'],
            ['AF-KAP', 'کاپیسا', 'کاپیسا', 'Kapisa'],
            ['AF-PAR', 'پروان', 'پروان', 'Parwan'],
            ['AF-WAR', 'وردګ', 'وردک', 'Wardak'],
            ['AF-LOG', 'لوګر', 'لوگر', 'Logar'],
            ['AF-NAN', 'ننګرهار', 'ننگرهار', 'Nangarhar'],
            ['AF-LAG', 'لغمان', 'لغمان', 'Laghman'],
            ['AF-PAN', 'پنجشیر', 'پنجشیر', 'Panjshir'],
            ['AF-BAM', 'بامیان', 'بامیان', 'Bamyan'],
            ['AF-GHA', 'غزني', 'غزنی', 'Ghazni'],
            ['AF-PKA', 'پکتیکا', 'پکتیکا', 'Paktika'],
            ['AF-PIA', 'پکتیا', 'پکتیا', 'Paktia'],
            ['AF-KHO', 'خوست', 'خوست', 'Khost'],
            ['AF-KNR', 'کونړ', 'کنر', 'Kunar'],
            ['AF-NUR', 'نورستان', 'نورستان', 'Nuristan'],
            ['AF-BDS', 'بدخشان', 'بدخشان', 'Badakhshan'],
            ['AF-TAK', 'تخار', 'تخار', 'Takhar'],
            ['AF-BGL', 'بغلان', 'بغلان', 'Baghlan'],
            ['AF-KDZ', 'کندز', 'کندز', 'Kunduz'],
            ['AF-SAM', 'سمنګان', 'سمنگان', 'Samangan'],
            ['AF-BAL', 'بلخ', 'بلخ', 'Balkh'],
            ['AF-JOW', 'جوزجان', 'جوزجان', 'Jowzjan'],
            ['AF-SAR', 'سرپل', 'سرپل', 'Sar-e Pol'],
            ['AF-FYB', 'فاریاب', 'فاریاب', 'Faryab'],
            ['AF-BDG', 'بادغیس', 'بادغیس', 'Badghis'],
            ['AF-HER', 'هرات', 'هرات', 'Herat'],
            ['AF-FRA', 'فراه', 'فراه', 'Farah'],
            ['AF-NIM', 'نیمروز', 'نیمروز', 'Nimroz'],
            ['AF-HEL', 'هلمند', 'هلمند', 'Helmand'],
            ['AF-KAN', 'کندهار', 'قندهار', 'Kandahar'],
            ['AF-ZAB', 'زابل', 'زابل', 'Zabul'],
            ['AF-URU', 'ارزګان', 'ارزگان', 'Uruzgan'],
            ['AF-DAY', 'دایکندي', 'دایکندی', 'Daykundi'],
            ['AF-GHO', 'غور', 'غور', 'Ghor'],
        ];
        foreach ($provinces as $i => [$code, $ps, $fa, $en]) {
            DB::table('provinces')->insert([
                'country_id' => $countryId,
                'code' => $code,
                'name' => json_encode(['ps' => $ps, 'fa' => $fa, 'en' => $en], JSON_UNESCAPED_UNICODE),
                'sort_order' => $i + 1,
            ]);
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS neighborhoods, districts, provinces, countries CASCADE');
    }
};
