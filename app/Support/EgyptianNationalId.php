<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class EgyptianNationalId
{
    public const GOVERNORATES = [
        '01' => 'Cairo',
        '02' => 'Alexandria',
        '03' => 'Port Said',
        '04' => 'Suez',
        '11' => 'Damietta',
        '12' => 'Dakahlia',
        '13' => 'Sharqia',
        '14' => 'Qalyubia',
        '15' => 'Kafr El Sheikh',
        '16' => 'Gharbia',
        '17' => 'Monufia',
        '18' => 'Beheira',
        '19' => 'Ismailia',
        '21' => 'Giza',
        '22' => 'Beni Suef',
        '23' => 'Fayoum',
        '24' => 'Minya',
        '25' => 'Assiut',
        '26' => 'Sohag',
        '27' => 'Qena',
        '28' => 'Aswan',
        '29' => 'Luxor',
        '31' => 'Red Sea',
        '32' => 'New Valley',
        '33' => 'Matrouh',
        '34' => 'North Sinai',
        '35' => 'South Sinai',
        '88' => 'Born outside Egypt',
    ];

    /**
     * بيفك الرقم القومي، ويرجع null لو الرقم شكله غلط.
     *
     * @return array{birth_date: CarbonImmutable, gender: string, governorate_code: string, governorate: string}|null
     */
    public static function parse(?string $id): ?array
    {
        // 14 رقم، والرقم الأول 2 (قرن 1900) أو 3 (قرن 2000)
        if (!is_string($id) || !preg_match('/^[23]\d{13}$/', $id)) {
            return null;
        }

        $year  = ($id[0] === '2' ? 1900 : 2000) + (int) substr($id, 1, 2);
        $month = (int) substr($id, 3, 2);
        $day   = (int) substr($id, 5, 2);

        if (!checkdate($month, $day, $year)) {
            return null;
        }

        $birthDate = CarbonImmutable::create($year, $month, $day)->startOfDay();
        if ($birthDate->isFuture()) {
            return null;
        }

        $code = substr($id, 7, 2);
        if (!isset(self::GOVERNORATES[$code])) {
            return null;
        }

        return [
            'birth_date'       => $birthDate,
            'gender'           => ((int) $id[12]) % 2 === 1 ? 'male' : 'female',
            'governorate_code' => $code,
            'governorate'      => self::GOVERNORATES[$code],
        ];
    }
}
