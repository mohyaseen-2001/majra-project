<?php

namespace App\Services;

class HospitalChatSearch
{
    public function __construct(private HospitalFinderService $hospitals) {}

    public function answer(string $question, bool $followUp, bool $english): array
    {
        $query = trim($question);
        $query = str_replace('،', ',', $query);
        if (preg_match('/(?:^|\s)(?:عند|قرب|بجانب|في|near|at|in)\s+([^؟?!.؛;]+?)(?=\s+(?:شو|وين|ما هو|what|where)\b|[؟?!.؛;]|$)/iu', $query, $match)) {
            $query = trim($match[1], " ,");
        } elseif (! $followUp) {
            $query = '';
        }

        $name = preg_replace('/^(?:منطقه|منطقة|area of)\s+/u', '', $this->normalized($query));
        $places = json_decode(file_get_contents(resource_path('data/jordan-chat-places.json')), true);
        // GeoNames lists multiple Prince Hasan neighborhoods. The suburb alias refers
        // specifically to the one in Amman's Al-Nasr district (GeoNames 11075959).
        $places[] = ['Prince Hasan Suburb, Amman', 'ضاحية الأمير حسن، عمّان', 31.96042, 35.98235, [
            'ضاحية الأمير حسن', 'ضاحية الأمير الحسن', 'ضاحية الأمير حسن عمان',
            'Prince Hasan Suburb', 'Prince Hassan Suburb',
        ]];
        $matches = [];
        foreach ($name === '' ? [] : $places as $place) {
            foreach ($place[4] as $alias) {
                if ($this->normalized($alias) === $name) {
                    $matches[] = $place;
                    break;
                }
            }
        }

        if (count($matches) !== 1) {
            if (preg_match('/^(?:شارع|street)\s+/iu', $name)) {
                return [
                    'answer' => $english
                        ? 'I could not locate that street. Type the neighborhood or a nearby public landmark so I can estimate the distance from there.'
                        : 'ما قدرت أحدد موقع هالشارع. اكتب اسم الحي أو معلم عام قريب منه، وبحسبلك المسافة التقريبية من هناك.',
                    'awaiting_hospital_location' => true,
                ];
            }
            return [
                'answer' => $english
                    ? 'Type a specific public landmark or area in Jordan so I can identify one location. For example: Amman.'
                    : 'اكتب اسم منطقة أو معلم عام واضح بالأردن عشان أحدد نقطة واحدة. مثال: عمّان.',
                'awaiting_hospital_location' => true,
            ];
        }

        [$labelEn, $labelAr, $latitude, $longitude] = $matches[0];
        $nearest = array_slice($this->hospitals->nearby($latitude, $longitude, null)['data'], 0, 3);
        if ($nearest === []) {
            return ['answer' => $english ? 'Hospital data is unavailable right now.' : 'بيانات المستشفيات غير متاحة حاليًا.'];
        }

        $lines = [$english
            ? "Nearest facilities in the hospital dataset from the reference point for {$labelEn} (straight-line distance):"
            : "أقرب المنشآت في بيانات المستشفيات من النقطة المرجعية لـ{$labelAr} (المسافة بخط مستقيم):"];
        foreach ($nearest as $i => $hospital) {
            $name = $english ? ($hospital['name_en'] ?? $hospital['name']) : $hospital['name'];
            $lines[] = sprintf('%d. %s — %.1f %s (%s, %s)', $i + 1, $name, $hospital['distance_km'], $english ? 'km' : 'كم', $hospital['latitude'], $hospital['longitude']);
        }
        $lines[] = $english ? 'Opening hours and emergency services are not verified.' : 'ساعات العمل وتوفر قسم الطوارئ غير مؤكّدين.';

        return ['answer' => implode("\n", $lines), 'source' => 'GeoNames / OpenStreetMap / HOT'];
    }

    private function normalized(string $value): string
    {
        $value = strtr(mb_strtolower($value), ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ـ' => '']);
        $value = preg_replace('/\p{M}+/u', '', $value);

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value));
    }
}
