<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;

class CompanyDeletionGuard
{
    public function reason(Company $company): ?string
    {
        if ($company->subscriptions()->whereIn('status', ['active', 'past_due', 'cancelled'])->where(function (Builder $query) {
            $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
        })->exists()) {
            return 'لا يمكن حذف الشركة قبل انتهاء اشتراكها النشط.';
        }

        if ($company->payments()->exists()) {
            return 'انتهى الاشتراك، لكن للشركة سجلات مالية محفوظة. أرشف الشركة بدل حذف سجل التدقيق.';
        }

        return null;
    }
}
