<?php

namespace App\Http\Controllers\Admin;

use App\Models\Subscription;
use Illuminate\Validation\Rule;

class AdminSubscriptionController extends AdminResourceController
{
    protected const MODEL = Subscription::class;
    protected const RELATIONS = ['company', 'plan', 'payments'];
    protected const SEARCHABLE = ['status', 'company_id'];

    protected function rules(bool $creating): array
    {
        $presence = $creating ? 'required' : 'sometimes';

        return [
            'company_id' => [$presence, 'integer', 'exists:companies,id'], 'subscription_plan_id' => [$presence, 'integer', 'exists:subscription_plans,id'],
            'status' => [$presence, Rule::in(['pending', 'active', 'cancelled', 'expired', 'past_due'])], 'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date'],
        ];
    }
}
