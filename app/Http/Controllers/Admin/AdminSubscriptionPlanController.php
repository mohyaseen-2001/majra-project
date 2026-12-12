<?php

namespace App\Http\Controllers\Admin;

use App\Models\SubscriptionPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AdminSubscriptionPlanController extends AdminResourceController
{
    protected const MODEL = SubscriptionPlan::class;
    protected const SEARCHABLE = ['name', 'slug', 'is_active'];

    public function destroy(Request $request, int $record): JsonResponse
    {
        $item = SubscriptionPlan::findOrFail($record);

        if ($item->subscriptions()->exists()) {
            return response()->json(['message' => 'لا يمكن حذف باقة مرتبطة باشتراك؛ أوقف نشرها بدلاً من ذلك.'], Response::HTTP_CONFLICT);
        }

        $item->delete();

        return response()->json(['message' => 'تم الحذف.']);
    }

    protected function rules(bool $creating): array
    {
        $presence = $creating ? 'required' : 'sometimes';

        return [
            'slug' => [$presence, 'string', 'max:60', Rule::unique('subscription_plans', 'slug')->ignore(request()->route('record'))],
            'name' => [$presence, 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:1000'], 'price' => [$presence, 'numeric', 'min:0', 'max:99999999'],
            'currency' => ['sometimes', 'string', 'size:3'], 'interval' => ['sometimes', Rule::in(['month', 'year'])], 'features' => ['sometimes', 'array'], 'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
