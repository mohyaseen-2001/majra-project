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

class AdminUserController extends AdminResourceController
{
    protected const MODEL = User::class;
    protected const RELATIONS = ['company'];
    protected const SEARCHABLE = ['name', 'email', 'role', 'is_suspended'];

    public function __construct(private CompanyDeletionGuard $deletionGuard) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $this->normalizeDates($request->validate($this->rules(true)));

        $item = DB::transaction(fn () => $this->createUser($validated));

        return response()->json(['data' => $item->refresh()], Response::HTTP_CREATED);
    }

    protected function prepareListItem(Model $item): void
    {
        $item->setAttribute('company_name', $item->company?->name);
        $item->setAttribute('registration_number', $item->company?->registration_number);
        $item->setAttribute('business_type', $item->company?->business_type);
    }

    public function update(Request $request, int $record): JsonResponse
    {
        $item = User::findOrFail($record);
        $validated = $this->normalizeDates($request->validate($this->rules(false)));
        if ($item->id === $request->user()->id) {
            unset($validated['role'], $validated['is_suspended']);
        }
        if ($item->company && isset($validated['role']) && $validated['role'] !== 'company') {
            return response()->json(['message' => 'احذف ملف الشركة بعد انتهاء اشتراكها قبل تغيير دور حسابها.'], Response::HTTP_CONFLICT);
        }

        DB::transaction(function () use ($item, $validated) {
            $companyFields = Arr::only($validated, ['company_name', 'registration_number', 'business_type', 'phone', 'website']);
            unset($validated['company_name'], $validated['registration_number'], $validated['business_type'], $validated['phone'], $validated['website']);
            $password = $validated['password'] ?? null;
            unset($validated['password']);
            $item->update($validated);
            if ($password) {
                $item->update(['password' => $password]);
            }
            if (($item->role === 'company' || $item->company) && $companyFields) {
                $companyFields['name'] = $companyFields['company_name'] ?? $item->company?->name ?? $item->name;
                unset($companyFields['company_name']);
                $item->company()->updateOrCreate([], $companyFields + ['status' => 'pending']);
            }
        });

        return response()->json(['data' => $item->refresh()]);
    }

    private function createUser(array $validated): User
    {
        $companyFields = Arr::only($validated, ['company_name', 'registration_number', 'business_type', 'phone', 'website']);
        unset($validated['company_name'], $validated['registration_number'], $validated['business_type'], $validated['phone'], $validated['website']);
        $user = User::create($validated);
        $user->forceFill(['email_verified_at' => now()])->save();

        if ($user->role === 'company') {
            $user->company()->create([
                'name' => $companyFields['company_name'] ?? $user->name,
                'registration_number' => $companyFields['registration_number'] ?? null,
                'business_type' => $companyFields['business_type'] ?? null,
                'phone' => $companyFields['phone'] ?? null,
                'website' => $companyFields['website'] ?? null,
                'status' => 'pending',
            ]);
        }

        return $user;
    }

    public function destroy(Request $request, int $record): JsonResponse
    {
        $item = User::findOrFail($record);

        if ($item->id === $request->user()->id || $item->role === 'admin') {
            return response()->json(['message' => 'لا يمكن حذف حساب الأدمن الحالي أو حساب أدمن آخر من هذه الشاشة.'], Response::HTTP_CONFLICT);
        }

        $company = $item->company;
        if ($company && ($reason = $this->deletionGuard->reason($company))) {
            return response()->json(['message' => $reason], Response::HTTP_CONFLICT);
        }
        $company?->delete();
        $item->delete();

        return response()->json(['message' => 'تم الحذف.']);
    }

    protected function rules(bool $creating): array
    {
        $presence = $creating ? 'required' : 'sometimes';

        return [
            'name' => [$presence, 'string', 'max:255'], 'email' => [$presence, 'email', 'max:255', Rule::unique('users', 'email')->ignore(request()->route('record'))],
            'role' => [$presence, Rule::in(['citizen', 'company', 'admin'])], 'is_suspended' => ['sometimes', 'boolean'],
            'password' => [$creating ? 'required' : 'sometimes', 'string', 'min:10'],
            'company_name' => ['nullable', 'required_if:role,company', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:120', Rule::unique('companies', 'registration_number')->ignore(Company::where('user_id', request()->route('record'))->value('id'))],
            'business_type' => ['nullable', 'string', 'max:80'], 'phone' => ['nullable', 'string', 'max:40'], 'website' => ['nullable', 'url', 'max:255'],
        ];
    }
}
