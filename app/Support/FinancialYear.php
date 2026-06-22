<?php

namespace App\Support;

use Carbon\Carbon;

class FinancialYear
{
    public static function parse(string $fy): array
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $fy, $matches)) {
            $startYear = (int) $matches[1];
            $endYear = (int) ('20'.$matches[2]);

            return [
                'label' => $fy,
                'start' => Carbon::create($startYear, 4, 1)->startOfDay(),
                'end' => Carbon::create($endYear, 3, 31)->endOfDay(),
            ];
        }

        $now = Carbon::now();
        $startYear = $now->month >= 4 ? $now->year : $now->year - 1;

        return [
            'label' => $startYear.'-'.substr((string) ($startYear + 1), -2),
            'start' => Carbon::create($startYear, 4, 1)->startOfDay(),
            'end' => Carbon::create($startYear + 1, 3, 31)->endOfDay(),
        ];
    }

    public static function currentLabel(): string
    {
        return static::parse(date('Y').'-'.substr((string) (date('Y') + 1), -2))['label'];
    }

    public static function options(int $yearsBack = 5): array
    {
        $current = static::parse(static::currentLabel());
        $startYear = (int) $current['start']->format('Y');
        $options = [];

        for ($i = 0; $i <= $yearsBack; $i++) {
            $year = $startYear - $i;
            $label = $year.'-'.substr((string) ($year + 1), -2);
            $options[$label] = static::parse($label);
        }

        return $options;
    }
}
