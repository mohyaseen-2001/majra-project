<?php

namespace App\Services;

use App\Models\CompanyRoute;
use App\Models\Report;
use App\Models\RoadClosure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class CompanyRouteNotifications
{
    public function __construct(private CompanyRouteMonitor $monitor) {}

    public function send(): int
    {
        $sent = 0;
        $routes = CompanyRoute::query()->whereNotNull('notify_since')
            ->whereHas('company.subscriptions', fn ($query) => $query->current()->paidPlan())
            ->with('company.user');

        foreach ($routes->lazyById() as $route) {
            $account = $route->company->user;
            if (! $account || $account->is_suspended || ! $account->email) {
                continue;
            }

            foreach ($this->monitor->nearby($route) as $match) {
                $hazard = $match['hazard'];
                if (! $this->isNew($route, $hazard)) {
                    continue;
                }

                $sent += (int) $this->sendOnce($route, $match, $account->email);
            }
        }

        return $sent;
    }

    private function isNew(CompanyRoute $route, Report|RoadClosure $hazard): bool
    {
        if ($hazard instanceof Report) {
            return in_array($hazard->risk_level, ['high', 'critical'], true)
                && ($hazard->reviewed_at ?? $hazard->ai_checked_at ?? $hazard->created_at)->gte($route->notify_since);
        }

        return $hazard->created_at->gte($route->notify_since)
            || ($hazard->starts_at !== null && $hazard->starts_at->gte($route->notify_since));
    }

    private function sendOnce(CompanyRoute $route, array $match, string $email): bool
    {
        $hazard = $match['hazard'];
        $identity = ['company_route_id' => $route->id, 'hazard_type' => $match['type'], 'hazard_id' => $hazard->id];
        $lockKey = implode(':', ['majra', 'route-notice', ...array_values($identity)]);

        return (bool) Cache::lock($lockKey, 120)->get(function () use ($identity, $route, $match, $hazard, $email) {
            $eligible = CompanyRoute::query()->whereKey($route->id)->where('notify_since', $route->notify_since)
                ->whereHas('company.subscriptions', fn ($query) => $query->current()->paidPlan())->exists();
            if (! $eligible) {
                return false;
            }
            DB::table('company_route_notices')->insertOrIgnore($identity);
            $notice = DB::table('company_route_notices')->where($identity);
            if ($notice->value('emailed_at') !== null) {
                return false;
            }

            $kind = $match['type'] === 'closure' ? 'إغلاق طريق سارٍ' : 'بلاغ منشور عالي الخطورة أو حرج';
            $link = route('company.routes', ['route' => $route->id]).'#hazard-'.$match['type'].'-'.$hazard->id;
            $body = "{$kind} قرب مسار «{$route->name}»\n{$hazard->title}\nالمسافة التقريبية عن المسار: {$match['distance_meters']} م\nراجع موقعه قبل اتخاذ قرار بشأن الرحلة.\n{$link}";
            try {
                Mail::raw($body, fn ($message) => $message->to($email)->subject('مَجرى | خطر جديد قرب مسار متابعة'));
                $notice->update(['emailed_at' => now()]);

                return true;
            } catch (TransportExceptionInterface $exception) {
                report($exception);

                return false;
            }
        });
    }
}
