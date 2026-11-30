<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyRoute;
use App\Services\CompanyRouteMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CompanyRoutesController extends Controller
{
    public function index(Request $request, CompanyRouteMonitor $monitor): View|RedirectResponse
    {
        $company = $this->paidCompany($request);
        if ($company === null) {
            return $this->subscriptionRequired();
        }

        $search = trim($request->string('search')->limit(120)->toString());
        $routes = $company->routes()->latest('id')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->paginate(5, ['*'], 'routes_page')->withQueryString();
        $selected = $request->filled('route')
            ? $company->routes()->find($request->integer('route'))
            : $routes->first();
        abort_if($request->filled('route') && ! $selected, 404);

        return view('company.routes', [
            'routes' => $routes,
            'search' => $search,
            'selected' => $selected,
            'matches' => $selected ? $monitor->nearby($selected) : collect(),
            'distance' => CompanyRouteMonitor::DISTANCE_METERS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $company = $this->paidCompany($request);
        if ($company === null) {
            return $this->subscriptionRequired();
        }

        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'points_json' => ['required', 'json', 'max:20000']]);
        $points = json_decode($data['points_json'], true);
        $validated = validator(['points' => $points], [
            'points' => ['required', 'array', 'list', 'min:2', 'max:80'],
            'points.*' => ['required', 'array:lat,lng'],
            'points.*.lat' => ['required', 'numeric', 'between:29,33.5'],
            'points.*.lng' => ['required', 'numeric', 'between:34.8,39.4'],
        ])->validate()['points'];
        $points = array_map(fn (array $point) => ['lat' => (float) $point['lat'], 'lng' => (float) $point['lng']], $validated);
        if (count(array_unique(array_map(fn (array $point) => implode(',', $point), $points))) < 2) {
            throw ValidationException::withMessages(['points' => 'أضف نقطتين مختلفتين على الأقل للمسار.']);
        }
        $route = $company->routes()->create(['name' => $data['name'], 'points' => $points]);

        return redirect()->route('company.routes', ['route' => $route->id])->with('success', 'تم حفظ المسار.');
    }

    public function notifications(Request $request, CompanyRoute $companyRoute): RedirectResponse
    {
        $company = $this->paidCompany($request);
        if ($company === null) {
            return $this->subscriptionRequired();
        }
        abort_unless($companyRoute->company_id === $company->id, 404);
        $enabled = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        $companyRoute->update(['notify_since' => $enabled ? ($companyRoute->notify_since ?? now()) : null]);

        return redirect()->route('company.routes', ['route' => $companyRoute->id])->with('success', 'تم تحديث إشعارات المسار.');
    }

    public function destroy(Request $request, CompanyRoute $companyRoute): RedirectResponse
    {
        $company = $this->paidCompany($request);
        if ($company === null) {
            return $this->subscriptionRequired();
        }
        abort_unless($companyRoute->company_id === $company->id, 404);
        $companyRoute->delete();

        return redirect()->route('company.routes')->with('success', 'تم حذف المسار.');
    }

    private function paidCompany(Request $request): ?Company
    {
        $company = $request->user()->company;

        return $company?->subscriptions()->current()->paidPlan()->exists() ? $company : null;
    }

    private function subscriptionRequired(): RedirectResponse
    {
        return redirect()->route('company.subscription')->with('info', 'متابعة المسارات متاحة باشتراك مدفوع وسارٍ.');
    }
}
