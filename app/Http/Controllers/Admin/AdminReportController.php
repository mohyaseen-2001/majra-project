<?php

namespace App\Http\Controllers\Admin;

use App\Models\Report;
use App\Services\ReliabilityPointsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AdminReportController extends AdminResourceController
{
    protected const MODEL = Report::class;
    protected const RELATIONS = ['user:id,name,email', 'reviewer:id,name', 'media', 'aiAnalyses'];
    protected const SEARCHABLE = ['title', 'description', 'status', 'risk_level', 'area_name'];

    public function __construct(private ReliabilityPointsService $points) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Report::class);

        return parent::index($request);
    }

    public function show(int $record): JsonResponse
    {
        $item = Report::with(self::RELATIONS)->findOrFail($record);
        $this->authorize('view', $item);

        return response()->json(['data' => $item]);
    }

    protected function applyFilter(Builder $query, string $filter, mixed $value): void
    {
        if ($filter === 'status' && $value === 'needs_review') {
            $query->whereIn('status', ['pending', 'ai_checked']);

            return;
        }

        parent::applyFilter($query, $filter, $value);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Report::class);
        $validated = $this->normalizeDates($request->validate($this->rules(true)));

        $validated['public_id'] = (string) str()->uuid();
        $validated['reviewed_by'] = $request->user()->id;
        $validated['reviewed_at'] = now();
        $validated['source'] = 'admin';
        $item = Report::create($validated);

        return response()->json(['data' => $item->refresh()], Response::HTTP_CREATED);
    }

    public function update(Request $request, int $record): JsonResponse
    {
        $item = Report::findOrFail($record);
        $this->authorize('update', $item);
        $validated = $this->normalizeDates($request->validate($this->rules(false)));
        $previousStatus = $item->status;
        $previousFalseFlag = (bool) $item->is_false_report;
        $nextStatus = $validated['status'] ?? $previousStatus;
        $nextFalseFlag = (bool) ($validated['is_false_report'] ?? $previousFalseFlag);

        if ($nextFalseFlag && $nextStatus !== 'rejected') {
            throw ValidationException::withMessages(['is_false_report' => 'لا يمكن تسجيل البلاغ الكاذب إلا مع قرار الرفض.']);
        }

        if (isset($validated['status']) && in_array($validated['status'], ['approved', 'rejected', 'resolved'], true)) {
            $validated['reviewed_by'] = $request->user()->id;
            $validated['reviewed_at'] = now();
            if ($validated['status'] === 'resolved') {
                $validated['resolved_at'] = now();
            }
        }

        if (array_key_exists('admin_note', $validated)) {
            $analysis = $item->aiAnalyses()->latest()->first();
            if ($analysis) {
                $analysis->update(['admin_notes' => $validated['admin_note']]);
            } else {
                $item->aiAnalyses()->create(['provider' => 'manual', 'status' => 'reviewed', 'admin_notes' => $validated['admin_note']]);
            }
            unset($validated['admin_note']);
        }

        $item->update($validated);

        if ($nextFalseFlag && ! $previousFalseFlag) {
            $this->points->flagFalseReport($item);
        }
        if ($nextStatus === 'approved' && $previousStatus !== 'approved') {
            $this->points->awardForApprovedReport($item->refresh());
        }

        return response()->json(['data' => $item->refresh()]);
    }

    public function destroy(Request $request, int $record): JsonResponse
    {
        $item = Report::findOrFail($record);
        $this->authorize('delete', $item);

        $item->load('media')->media->each(fn ($media) => Storage::disk($media->disk)->delete($media->path));
        $item->delete();

        return response()->json(['message' => 'تم الحذف.']);
    }

    protected function rules(bool $creating): array
    {
        $presence = $creating ? 'required' : 'sometimes';

        return [
            'title' => [$presence, 'string', 'max:140'], 'description' => [$presence, 'string', 'max:2000'],
            'hazard_type' => [$presence, Rule::in(['flood', 'waterlogging', 'road_hazard', 'other'])],
            'risk_level' => [$presence, Rule::in(['unknown', 'low', 'medium', 'high', 'critical'])],
            'status' => [$presence, Rule::in(Report::STATUSES)], 'area_name' => [$presence, 'string', 'max:120'],
            'latitude' => [$presence, 'numeric', 'between:29,33.5'], 'longitude' => [$presence, 'numeric', 'between:34.8,39.4'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'is_false_report' => [$creating ? 'prohibited' : 'sometimes', 'boolean'],
        ];
    }
}
