<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

abstract class AdminResourceController extends Controller
{
    protected const MODEL = Model::class;
    protected const RELATIONS = [];
    protected const SEARCHABLE = [];

    abstract protected function rules(bool $creating): array;

    public function index(Request $request): JsonResponse
    {
        $searchable = static::SEARCHABLE;
        $query = static::MODEL::query()->with(static::RELATIONS)->latest();

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function (Builder $builder) use ($search, $searchable) {
                foreach ($searchable as $column) {
                    $builder->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        foreach (['status', 'risk_level', 'severity', 'role', 'is_active'] as $filter) {
            if ($request->filled($filter) && in_array($filter, $searchable, true)) {
                $this->applyFilter($query, $filter, $request->query($filter));
            }
        }

        $page = $query->paginate(5);

        $page->getCollection()->each($this->prepareListItem(...));

        return response()->json([
            'data' => $page->items(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function show(int $record): JsonResponse
    {
        $item = static::MODEL::with(static::RELATIONS)->findOrFail($record);

        return response()->json(['data' => $item]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->normalizeDates($request->validate($this->rules(true)));

        $item = static::MODEL::create($validated);

        return response()->json(['data' => $item->refresh()], Response::HTTP_CREATED);
    }

    public function update(Request $request, int $record): JsonResponse
    {
        $item = static::MODEL::findOrFail($record);
        $validated = $this->normalizeDates($request->validate($this->rules(false)));
        $item->update($validated);

        return response()->json(['data' => $item->refresh()]);
    }

    public function destroy(Request $request, int $record): JsonResponse
    {
        $item = static::MODEL::findOrFail($record);
        $item->delete();

        return response()->json(['message' => 'تم الحذف.']);
    }

    protected function applyFilter(Builder $query, string $filter, mixed $value): void
    {
        $query->where($filter, $value);
    }

    protected function prepareListItem(Model $item): void {}

    protected function normalizeDates(array $validated): array
    {
        foreach (['starts_at', 'ends_at', 'published_at', 'expires_at', 'source_verified_at'] as $field) {
            if (isset($validated[$field])) {
                $validated[$field] = Carbon::parse($validated[$field])->setTimezone(config('app.timezone'));
            }
        }

        return $validated;
    }
}
