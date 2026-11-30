<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Models\Alert;
use App\Models\Contact;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function home(): View
    {
        try {
            $activeAlerts = Alert::query()->currentlyActive()->prioritized()->limit(3)->get();
        } catch (QueryException $exception) {
            report($exception);
            $activeAlerts = null;
        }

        return view('welcome', compact('activeAlerts'));
    }

    public function about(): View
    {
        return view('pages.info');
    }

    public function safety(): View { return view('pages.safety'); }

    public function pricing(): View
    {
        return view('pages.pricing', ['plans' => SubscriptionPlan::query()->where('is_active', true)->orderBy('price')->get()]);
    }

    public function contact(): View { return view('pages.contact'); }

    public function storeContact(StoreContactRequest $request): RedirectResponse
    {
        Contact::create(Arr::only($request->validated(), ['name', 'email', 'subject', 'message']) + [
            'user_id' => $request->user()?->id,
        ]);

        return redirect()->route('contact')->with('success', 'وصلت رسالتك إلى فريق مَجرى. شكراً لتواصلك.');
    }
}
