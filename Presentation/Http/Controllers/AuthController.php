<?php

namespace Presentation\Http\Controllers;

use BLL\Exceptions\AuthorizationException;
use BLL\Services\AuthAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthAuditService $authService
    ) {
    }

    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('auth_user_id')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        try {
            $user = $this->authService->authenticate($validated['username'], $validated['password']);
            $request->session()->put('auth_user_id', $user->UserID);
            $request->session()->put('auth_agency_id', $user->employee?->AgencyID ?? 1);

            return redirect()->route('dashboard')->with('success', "مرحباً بك، {$user->employee?->FullName}");
        } catch (AuthorizationException $e) {
            return back()->withInput(['username' => $validated['username']])->with('error', $e->getMessage());
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'تم تسجيل الخروج بنجاح.');
    }
}
