<?php

namespace App\Http\Controllers;

use App\Services\HospitalChatSearch;
use App\Services\RoadStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SafetyAssistantController extends Controller
{
    public function __invoke(Request $request, RoadStatus $roads, HospitalChatSearch $hospitals): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'hospital_location_reply' => ['sometimes', 'boolean'],
        ]);
        $followUp = (bool) ($data['hospital_location_reply'] ?? false);
        $topic = $this->topic($data['question'], $followUp);

        if ($topic === 'urgent') {
            return response()->json(['answer' => 'إذا كان هناك خطر مباشر، ابتعد إلى مكان آمن واتصل برقم الطوارئ الموحد 911 فوراً. لا تدخل المياه ولا تحاول إنقاذ أحد بنفسك إذا كان ذلك يعرّضك للخطر.', 'source' => 'مديرية الأمن العام الأردنية', 'urgent' => true]);
        }
        if ($topic === 'emergency') {
            return response()->json(['answer' => 'رقم الطوارئ الموحد في الأردن 911. تذكر بوابة الأردن أيضاً الإسعاف 193 والإطفاء 199. عند خطر مباشر اتصل بـ911 واتبع تعليمات المستجيب.', 'source' => 'بوابة الأردن الرسمية', 'urgent' => true]);
        }
        if ($topic === 'road_status') {
            $english = ! preg_match('/\p{Arabic}/u', $data['question']);
            if (! $request->user()?->hasRole('citizen')) {
                return response()->json(['answer' => $english
                    ? 'Sign in with a citizen account to view current road records and the map.'
                    : 'سجّل الدخول بحساب مواطن عشان تشوف سجلات الطرق الحالية والخريطة.']);
            }

            if ($area = $this->roadArea($data['question'])) {
                return response()->json($roads->forArea($area, $english));
            }

            return response()->json(['answer' => $english
                ? 'Include the area name in your question. For example, “What roads are closed in Sahab?”'
                : 'اكتب اسم المنطقة مع سؤالك، مثلاً «شو وضع الطرق في سحاب؟».']);
        }
        if ($topic === 'map') {
            return response()->json(['answer' => 'تُستخدم ألوان الخريطة لتمييز مستوى الخطر المسجل في البلاغ. تحقق من حالة البلاغ ووقت تحديثه ومصدره؛ الألوان لا تغني عن تعليمات الجهات الرسمية.']);
        }
        if ($topic === 'report') {
            return response()->json(['answer' => 'لإرسال بلاغ، سجّل الدخول كمواطن، افتح «أرسل بلاغاً»، أضف صورة التقطتها من مكان آمن، وحدد الموقع والوصف. يُحال البلاغ للمراجعة عند تعذّر حسم فحص الصورة، ولا يُتتبع موقعك في الخلفية.']);
        }
        if ($topic === 'hospital') {
            return response()->json($hospitals->answer(
                $data['question'],
                $followUp,
                ! preg_match('/\p{Arabic}/u', $data['question']),
            ));
        }
        if ($topic === 'flood') {
            return response()->json(['answer' => 'لا تعبر المياه الجارية أو الأنفاق المغمورة بالمركبة أو سيراً، وابتعد عن مجرى السيل. لا تقترب لتصوير الخطر، واتبع التنبيهات الرسمية المحلية.']);
        }

        return response()->json(['answer' => 'أستطيع المساعدة بمعلومات السلامة، البلاغات، ألوان الخريطة، أرقام الطوارئ والمستشفيات. لم أتمكن من تحديد الإجابة؛ راجع دليل السلامة أو اتصل بـ911 عند الخطر المباشر.', 'source' => 'دليل السلامة في مَجرى']);
    }

    private function roadArea(string $question): ?string
    {
        $question = rtrim(trim($question), "?.! \t\n\r\0\x0B");
        $question = preg_replace('/[؟.!]+$/u', '', $question);
        $question = preg_replace('/\s+(?:حالي[ًااً]+|الآن|اليوم|هسه|هسا|right now|now|today)$/iu', '', $question);

        if (! preg_match('/(?:^|\s)(?:في\s+منطقة\s+|في\s+|حول\s+|قرب\s+|بمنطقة\s+|ب(?=\p{Arabic})|in\s+|near\s+|around\s+)([\p{L}\p{M}\p{N}][\p{L}\p{M}\p{N}\s,،–—\x27-]{0,119})$/iu', $question, $match)) {
            return null;
        }

        $area = trim($match[1]);

        return preg_match('/^(?:منطقتي|موقعي|هون|هنا|here|my area|my location)$/iu', $area) ? null : $area;
    }

    private function topic(string $question, bool $hospitalFollowUp): ?string
    {
        $rules = [
            'urgent' => '/خطر مباشر|في خطر|عالق|غريق|إصابة|مصاب|انجراف|محاصر|حادث|\b(?:trapped|drowning|immediate danger|injured|accident)\b/iu',
            'emergency' => '/رقم|أرقام|طوارئ|إسعاف|اسعاف|دفاع مدني|إطفاء|اطفاء|\b(?:emergency|911|ambulance|fire brigade)\b/iu',
            'road_status' => '/(?:وضع|حالة) (?:الطرق|الطريق|الشوارع)|(?:[اإ]غلاقات?|سكر|تسكير) (?:الطرق|الطريق|الشوارع)|(?:طرق|الطرق|شوارع|الشوارع|طريق|الطريق) (?:مسك[ّ]?ر[هة]?|مغلق[هة]?)|\b(?:road (?:status|conditions?|closures?)|closed roads?|roads? (?:are |is )?closed)\b/iu',
            'map' => '/لون|ألوان|الوان|الخريطة|مستوى الخطر|\b(?:map colou?rs?|risk levels?|legend)\b/iu',
            'report' => '/بلاغ|أرسل|ارسل|صورة|موقع|\b(?:submit|file|send) (?:a |the )?report\b/iu',
            'hospital' => '/مستشف[ىي]|مستشفيات|\b(?:hospitals?|medical cent(?:er|re)s?)\b/iu',
            'flood' => '/مطر|سيل|سيول|مياه|نفق|طريق|\b(?:flood(?:ing|s)?|heavy rain|submerged roads?)\b/iu',
        ];

        foreach (['urgent', 'emergency', 'road_status', 'hospital', 'map', 'report', 'flood'] as $topic) {
            if (preg_match($rules[$topic], $question)) {
                return $topic;
            }
        }

        if ($hospitalFollowUp) {
            return 'hospital';
        }

        if (! $key = config('services.gemini.key')) {
            return null;
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key, 'Api-Revision' => '2026-05-20'])
                ->withOptions(['version' => 1.1])
                ->connectTimeout(2)->timeout(5)
                ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                    'model' => config('services.gemini.model'),
                    'store' => false,
                    'input' => 'Classify the Majra safety question as exactly one of urgent, emergency, road_status, map, report, hospital, flood, or unknown. Use road_status for requests about current road conditions or closures. Never answer the question. Question: '.$question,
                ])->throw()->json();
            $text = collect($response['steps'] ?? [])->where('type', 'model_output')
                ->flatMap(fn ($step) => $step['content'] ?? [])->firstWhere('type', 'text')['text'] ?? '';
            $topic = trim($text);

            return array_key_exists($topic, $rules) ? $topic : null;
        } catch (\Illuminate\Http\Client\HttpClientException) {
            return null;
        }
    }
}
