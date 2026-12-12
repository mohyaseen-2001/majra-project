<?php

namespace App\Http\Controllers\Admin;

use App\Models\Company;
use App\Models\User;
use App\Services\CompanyDeletionGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AdminCompanyController extends AdminResourceController
{
    protected const MODEL = Company::class;
    protected const RELATIONS = ['user:id,name,email', 'areas', 'subscriptions'];
    protected const SEARCHABLE = ['name', 'status', 'business_type'];

    public function __construct(private CompanyDeletionGuard $deletionGuard) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $this->normalizeDates($request->validate($this->rules(true)));

        $item = DB::transaction(fn () => $this->createCompanyWithAccount($validated));

        return response()->json(['data' => $item->refresh()], Response::HTTP_CREATED);
    }

    protected function prepareListItem(Model $item): void
    {
        $item->setAttribute('account_name', $item->user?->name);
        $item->setAttribute('email', $item->user?->email);
        $item->setAttribute('subscription_status', $item->subscriptions->sortByDesc('created_at')->first()?->status ?? 'none');
    }

    public function update(Request $request, int $record): JsonResponse
    {
        $item = Company::findOrFail($record);
        $validated = $this->normalizeDates($request->validate($this->rules(false)));

        DB::transaction(function () use ($item, $validated) {
            $userFields = Arr::only($validated, ['account_name', 'email', 'password']);
            unset($validated['account_name'], $validated['email'], $validated['password']);
            $item->update($validated);
            $account = $item->user;
            if ($account) {
                if (isset($userFields['account_name'])) {
                    $account->name = $userFields['account_name'];
                }
                if (isset($userFields['email'])) {
                    $account->email = $userFields['email'];
                }
                if (! empty($userFields['password'])) {
                    $account->password = $userFields['password'];
                }
                $account->save();
            }
        });

        return response()->json(['data' => $item->refresh()]);
    }

    private function createCompanyWithAccount(array $validated): Company
    {
        $account = User::create([
            'name' => $validated['account_name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'company',
        ]);
        $account->forceFill(['email_verified_at' => now()])->save();
        unset($validated['account_name'], $validated['email'], $validated['password']);

        return Company::create($validated + ['user_id' => $account->id]);
    }

    public function destroy(Request $request, int $record): JsonResponse
    {
        $item = Company::findOrFail($record);

        if ($reason = $this->deletionGuard->reason($item)) {
            return response()->json(['message' => $reason], Response::HTTP_CONFLICT);
        }

        $account = $item->user;
        $item->delete();
        if ($account && $account->exists) {
            $account->delete();
        }

        return response()->json(['message' => 'تم الحذف.']);
    }

    protected function rules(bool $creating): array
    {
        $presence = $creating ? 'required' : 'sometimes';

        return [
            'account_name' => [$presence, 'string', 'max:255'], 'email' => [$presence, 'email', 'max:255', Rule::unique('users', 'email')->ignore(Company::find(request()->route('record'))?->user_id)],
            'password' => [$creating ? 'required' : 'sometimes', 'nullable', 'string', 'min:10'],
            'name' => [$presence, 'string', 'max:255'], 'registration_number' => ['nullable', 'string', 'max:120', Rule::unique('companies', 'registration_number')->ignore(request()->route('record'))],
            'business_type' => ['nullable', 'string', 'max:80'], 'phone' => ['nullable', 'string', 'max:40'], 'website' => ['nullable', 'url', 'max:255'],
            'status' => [$presence, Rule::in(['pending', 'approved', 'rejected', 'archived'])],
        ];
    }
}
