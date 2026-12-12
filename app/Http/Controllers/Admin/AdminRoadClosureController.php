<?php

namespace App\Http\Controllers\Admin;

use App\Models\RoadClosure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AdminRoadClosureController extends AdminResourceController
{
    protected const MODEL = RoadClosure::class;
    protected const RELATIONS = ['creator:id,name'];
    protected const SEARCHABLE = ['title', 'area_name', 'status'];

    public function store(Request $request): JsonResponse
    {
        $validated = $this->normalizeDates($request->validate($this->rules(true)));

        $validated['created_by'] = $request->user()->id;
        $item = RoadClosure::create($validated);

        return response()->json(['data' => $item->refresh()], Response::HTTP_CREATED);
    }

    protected function rules(bool $creating): array
    {
        $presence = $creating ? 'required' : 'sometimes';

        return [
            'title' => [$presence, 'string', 'max:140'], 'description' => ['nullable', 'string', 'max:2000'], 'area_name' => [$presence, 'string', 'max:120'],
            'status' => [$presence, Rule::in(['active', 'closed', 'demo'])], 'latitude' => [$presence, 'numeric', 'between:29,33.5'],
            'longitude' => [$presence, 'numeric', 'between:34.8,39.4'], 'diversion' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'source_name' => ['nullable', 'string', 'max:160'],
            'source_url' => ['nullable', 'url:http,https', 'max:2048'],
            'source_verified_at' => ['nullable', 'date', 'before_or_equal:now'],
            'vehicle_restrictions' => ['nullable', 'string', 'max:255'],
        ];
    }
}
