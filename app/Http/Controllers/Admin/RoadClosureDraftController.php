<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RoadClosureDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoadClosureDraftController extends Controller
{
    public function __invoke(Request $request, RoadClosureDraftService $drafts): JsonResponse
    {
        $data = $request->validate([
            'announcement' => ['required', 'string', 'min:15', 'max:6000'],
            'source_url' => ['required', 'url:http,https', 'max:2048'],
        ]);
        $draft = $drafts->extract($data['announcement']);
        if ($draft === null) {
            return response()->json(['message' => 'تعذّر استخراج المسودة. يمكنك تعبئة الحقول يدويًا.'], 503);
        }

        return response()->json(['data' => $draft + ['source_url' => $data['source_url']]]);
    }
}
