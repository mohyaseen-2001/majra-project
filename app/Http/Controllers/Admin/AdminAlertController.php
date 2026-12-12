<?php

namespace App\Http\Controllers\Admin;

use App\Models\Alert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AdminAlertController extends AdminResourceController
{
    protected const MODEL = Alert::class;
    protected const RELATIONS = ['creator:id,name'];
    protected const SEARCHABLE = ['title', 'area_name', 'severity', 'is_active'];

    public function store(Request $request): JsonResponse
    {
        $validated = $this->normalizeDates($request->validate($this->rules(true)));

        $validated['created_by'] = $request->user()->id;
        $item = Alert::create($validated);

        return response()->json(['data' => $item->refresh()], Response::HTTP_CREATED);
    }

    protected function rules(bool $creating): array
    {
        $presence = $creating ? 'required' : 'sometimes';

        return [
            'title' => [$presence, 'string', 'max:140'], 'message' => [$presence, 'string', 'max:2000'],
            'severity' => [$presence, Rule::in(['info', 'warning', 'critical'])], 'area_name' => ['nullable', 'string', 'max:120'],
            'source' => [$presence, Rule::in(['admin', 'official', 'demo'])], 'is_active' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'], 'expires_at' => ['nullable', 'date'],
        ];
    }
}
