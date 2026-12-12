<?php

namespace App\Http\Controllers\Admin;

use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AdminPaymentController extends AdminResourceController
{
    protected const MODEL = Payment::class;
    protected const RELATIONS = ['company', 'subscription'];
    protected const SEARCHABLE = ['status', 'company_id'];

    public function destroy(Request $request, int $record): JsonResponse
    {
        $item = Payment::findOrFail($record);

        if ($item->status === 'paid') {
            return response()->json(['message' => 'سجل الدفع الناجح محفوظ للتدقيق ولا يمكن حذفه.'], Response::HTTP_CONFLICT);
        }

        $item->delete();

        return response()->json(['message' => 'تم الحذف.']);
    }

    protected function rules(bool $creating): array
    {
        $presence = $creating ? 'required' : 'sometimes';

        return [
            'company_id' => [$presence, 'integer', 'exists:companies,id'], 'subscription_id' => ['nullable', 'integer', 'exists:subscriptions,id'],
            'amount' => [$presence, 'numeric', 'min:0', 'max:99999999'], 'currency' => ['sometimes', 'string', 'size:3'],
            'status' => [$presence, Rule::in(['pending', 'paid', 'failed', 'refunded'])], 'provider' => ['sometimes', Rule::in(['stripe', 'manual'])],
        ];
    }
}
