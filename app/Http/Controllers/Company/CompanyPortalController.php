<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Company;
use App\Models\CompanyArea;
use App\Models\Report;
use App\Models\RoadClosure;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\StripeCheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CompanyPortalController extends Controller
{
    private function company(Request $request)
    {
        return $request->user()->company()->firstOrCreate([], ['name' => $request->user()->name, 'status' => 'active']);
    }

    public function dashboard(Request $request): View
    {
        $company = $this->company($request);
        $areas = $company->areas;
        $activeSubscription = $this->activeSubscription($company);
        $monitoring = $this->hasPaidPlan($activeSubscription);
        $monitoredAreas = $monitoring ? $areas : collect();
        $reports = $this->inAreas(Report::query()->publiclyVisible(), $monitoredAreas)
            ->latest()->limit(6)->get();
        $alerts = Alert::query()->where('is_active', true)
            ->whereIn('area_name', $monitoredAreas->where('alerts_enabled', true)->pluck('area_name'))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->latest('published_at')->limit(5)->get();

        return view('company.dashboard', [
            'company' => $company,
            'areaCount' => $areas->count(),
            'reports' => $reports,
            'closureCount' => $this->inAreas(RoadClosure::query()->currentlyActive(), $monitoredAreas)->count(),
            'activeSubscription' => $activeSubscription,
            'monitoring' => $monitoring,
            'hasOperations' => $this->hasOperations($activeSubscription),
            'alerts' => $alerts,
        ]);
    }

    public function areas(Request $request): View|RedirectResponse
    {
        if (! $this->canMonitor($request)) {
            return $this->monitoringRequired();
        }
        return view('company.areas', ['areas' => $this->company($request)->areas()->orderBy('area_name')->get()]);
    }

    public function storeArea(Request $request): RedirectResponse
    {
        if (! $this->canMonitor($request)) {
            return $this->monitoringRequired();
        }
        $company = $this->company($request);
        $data = $request->validate([
            'area_name' => ['required', 'string', 'max:120'],
            'center_latitude' => ['nullable', 'required_with:center_longitude', 'numeric', 'between:29,34'],
            'center_longitude' => ['nullable', 'required_with:center_latitude', 'numeric', 'between:34,40'],
            'radius_km' => ['required', 'integer', 'between:1,100'],
            'alerts_enabled' => ['sometimes', 'boolean'],
        ]);
        $company->areas()->updateOrCreate(['area_name' => trim($data['area_name'])], $data + ['alerts_enabled' => true]);

        return back()->with('success', 'تم حفظ منطقة المتابعة.');
    }

    public function destroyArea(Request $request, CompanyArea $area): RedirectResponse
    {
        abort_unless($area->company_id === $this->company($request)->id, 404);
        if (! $this->canMonitor($request)) {
            return $this->monitoringRequired();
        }
        $area->delete();

        return back()->with('success', 'تم حذف المنطقة من قائمة المتابعة.');
    }

    public function reports(Request $request): View|RedirectResponse
    {
        $company = $this->company($request);
        $subscription = $this->activeSubscription($company);
        if (! $this->hasPaidPlan($subscription)) {
            return $this->monitoringRequired();
        }
        $areas = $company->areas;
        $filters = $request->validate([
            'risk_level' => ['nullable', 'in:low,medium,high,critical,unknown'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $query = $this->inAreas(Report::query()->publiclyVisible(), $areas);
        if (! empty($filters['risk_level'])) {
            $query->where('risk_level', $filters['risk_level']);
        }
        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }
        $reports = $query->with('media')->latest()->paginate(5)->withQueryString();
        $closures = $this->inAreas(RoadClosure::query()->currentlyActive(), $areas)->latest()->paginate(5, ['*'], 'closures_page')->withQueryString();
        $hasOperations = $this->hasOperations($subscription);

        return view('company.reports', compact('reports', 'closures', 'hasOperations'));
    }

    public function operations(Request $request): View|RedirectResponse
    {
        $company = $this->company($request);
        $subscription = $this->activeSubscription($company);
        if (! $this->hasPaidPlan($subscription)) {
            return $this->monitoringRequired();
        }
        if (! $this->hasOperations($subscription)) {
            return redirect()->route('company.subscription')
                ->with('info', 'سجل الإغلاقات السابقة والملخص التشغيلي متاحان ضمن باقة العمليات.');
        }

        $filters = $request->validate([
            'area' => ['nullable', 'integer'],
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d', 'before_or_equal:today'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:today'],
        ]);
        $areas = $company->areas()->orderBy('area_name')->get();
        $selectedArea = $filters['area'] ?? null;
        $selectedAreas = $selectedArea === null ? $areas : $areas->where('id', $selectedArea);
        abort_if($selectedArea !== null && $selectedAreas->isEmpty(), 404);
        $from = $filters['from'] ?? today()->subDays(29)->toDateString();
        $to = $filters['to'] ?? today()->toDateString();

        $closureDate = DB::raw('COALESCE(starts_at, created_at)');
        $closureQuery = $this->inAreas(RoadClosure::query()->historical(), $selectedAreas)
            ->whereDate($closureDate, '>=', $from)->whereDate($closureDate, '<=', $to);
        $mostAffected = (clone $closureQuery)->select('area_name')->selectRaw('COUNT(*) as total')
            ->groupBy('area_name')->orderByDesc('total')->orderBy('area_name')->first();
        $closures = $closureQuery->orderByRaw('COALESCE(starts_at, created_at) DESC')->orderByDesc('id')
            ->paginate(5)->withQueryString();

        $reportQuery = $this->inAreas(Report::query()->publiclyVisible(), $selectedAreas)
            ->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to);
        $reportCount = (clone $reportQuery)->count();
        $highRiskCount = $reportQuery->whereIn('risk_level', ['high', 'critical'])->count();

        return view('company.operations', compact(
            'areas', 'selectedArea', 'from', 'to', 'closures', 'mostAffected', 'reportCount', 'highRiskCount',
        ));
    }

    private function activeSubscription(Company $company): ?Subscription
    {
        return $company->subscriptions()->with('plan')->current()
            ->latest('starts_at')->latest('id')->first();
    }

    private function canMonitor(Request $request): bool
    {
        return $this->hasPaidPlan($this->activeSubscription($this->company($request)));
    }

    private function hasPaidPlan(?Subscription $subscription): bool
    {
        return (float) ($subscription?->plan?->price ?? 0) > 0;
    }

    private function hasOperations(?Subscription $subscription): bool
    {
        return $this->hasPaidPlan($subscription) && $subscription?->plan?->slug === 'operations';
    }

    private function monitoringRequired(): RedirectResponse
    {
        return redirect()->route('company.subscription')
            ->with('info', 'اختر اشتراكاً مدفوعاً لتفعيل متابعة المناطق والتنبيهات.');
    }

    private function inAreas(Builder $query, Collection $areas): Builder
    {
        $connection = $query->getModel()->getConnection();
        $sqlite = $connection->getDriverName() === 'sqlite';
        if ($sqlite) {
            $connection->getPdo()->sqliteCreateFunction('majra_within_radius', static function (
                float $latitude, float $longitude, float $centerLatitude, float $centerLongitude, float $radius,
            ): int {
                $latitude = deg2rad($latitude);
                $dot = sin($latitude) * sin($centerLatitude)
                    + cos($latitude) * cos($centerLatitude) * cos(deg2rad($longitude) - $centerLongitude);

                return (int) ($dot >= cos($radius / 6371.0088));
            }, 5);
        }

        return $query->where(function (Builder $matches) use ($areas, $sqlite) {
            $matches->whereRaw('1 = 0');

            foreach ($areas as $area) {
                if ($area->center_latitude === null || $area->center_longitude === null) {
                    $matches->orWhere('area_name', $area->area_name);

                    continue;
                }

                $latitude = deg2rad((float) $area->center_latitude);
                $longitude = deg2rad((float) $area->center_longitude);
                if ($sqlite) {
                    $matches->orWhereRaw('majra_within_radius(latitude, longitude, ?, ?, ?) = 1', [$latitude, $longitude, $area->radius_km]);

                    continue;
                }

                $matches->orWhereRaw(
                    '(SIN(RADIANS(latitude)) * ? + COS(RADIANS(latitude)) * ? * COS(RADIANS(longitude) - ?)) >= ?',
                    [sin($latitude), cos($latitude), $longitude, cos($area->radius_km / 6371.0088)],
                );
            }
        });
    }

    public function subscription(Request $request): View
    {
        $company = $this->company($request);
        $activeSubscription = $this->activeSubscription($company);

        return view('company.subscription', [
            'plans' => SubscriptionPlan::query()->where('is_active', true)->orderBy('price')->get(),
            'subscription' => $activeSubscription ?? $company->subscriptions()->with('plan')->latest('id')->first(),
            'activeSubscription' => $activeSubscription,
            'payments' => $company->payments()->latest()->limit(10)->get(),
            'stripeReady' => StripeCheckoutService::configured(),
        ]);
    }
}
