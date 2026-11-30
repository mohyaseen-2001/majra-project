<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Report;
use App\Models\RoadClosure;
use Illuminate\Database\Eloquent\Builder;

class RoadStatus
{
    private const AREA_REPLACEMENTS = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ّ' => '', 'ـ' => '',
        '-' => ' ', '–' => ' ', '—' => ' ', '،' => ' ', ',' => ' ',
    ];

    public function forArea(string $area, bool $english): array
    {
        $groups = $english
            ? ['Road closures', 'Alerts', 'Published reports']
            : ['إغلاقات الطرق', 'التنبيهات', 'البلاغات المنشورة'];
        $queries = [
            RoadClosure::query()->currentlyActive()->latest('updated_at'),
            Alert::query()->currentlyActive()->prioritized(),
            Report::query()->publiclyVisible()->where('status', 'approved')->latest('updated_at'),
        ];
        $lines = [$english ? "Current records in Majra for {$area}" : "السجلات الحالية في مَجرى لمنطقة {$area}"];
        $found = false;

        foreach ($queries as $index => $query) {
            $this->filterArea($query, $area);
            $records = $query->latest('id')->limit(4)->get(['title', 'area_name', 'updated_at']);
            if ($records->isEmpty()) {
                continue;
            }

            $found = true;
            $lines[] = $groups[$index];
            foreach ($records->take(3) as $record) {
                $updated = $record->updated_at?->timezone('Asia/Amman')->format('d/m/Y H:i');
                $lines[] = "• {$record->title} · {$record->area_name}".($updated ? " · {$updated}" : '');
            }
            if ($records->count() > 3) {
                $lines[] = $english ? 'More records on the map.' : 'في سجلات إضافية على الخريطة.';
            }
        }

        return [
            'answer' => $found
                ? implode("\n", $lines)
                : ($english
                    ? "Majra has no current closures, alerts or published reports matching {$area}. This does not confirm that roads are open."
                    : "ما في إغلاقات سارية أو تنبيهات أو بلاغات منشورة مطابقة لـ{$area} في مَجرى حاليًا. تابع تعليمات الجهات الرسمية للتأكد من وضع الطريق."),
            'map_url' => route('map', ['area' => $area], false),
            'map_label' => $english ? 'View the map' : 'اعرض المنطقة على الخريطة',
        ];
    }

    public function filterArea(Builder $query, string $area): void
    {
        $normalized = 'area_name';
        foreach (self::AREA_REPLACEMENTS as $from => $to) {
            $normalized = "REPLACE({$normalized}, '{$from}', '{$to}')";
        }
        // Normalize separators in labels such as "عمّان - وادي السير".
        $normalized = "LOWER(TRIM(REPLACE(REPLACE({$normalized}, '  ', ' '), '  ', ' ')))";
        $term = mb_strtolower(trim(preg_replace('/\s+/u', ' ', strtr($area, self::AREA_REPLACEMENTS))));

        if ($term === '' || preg_match('/[%_\\\\]/u', $term)) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(fn (Builder $match) => $match
            ->whereRaw("{$normalized} = ?", [$term])
            ->orWhereRaw("{$normalized} LIKE ?", ["{$term} %"])
            ->orWhereRaw("{$normalized} LIKE ?", ["% {$term}"])
            ->orWhereRaw("{$normalized} LIKE ?", ["% {$term} %"]));
    }
}
