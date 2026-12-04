<?php

namespace Presentation\Http\Middleware;

use BLL\Services\AuthAuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class AuthSessionMiddleware
{
    public function __construct(
        private readonly AuthAuditService $authService
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->session()->get('auth_user_id');

        if (! $userId) {
            return redirect()->route('login')->with('error', 'يرجى تسجيل الدخول للوصول إلى النظام.');
        }

        $user = $this->authService->getUserById((int) $userId);
        if (! $user || $user->Status !== 'ACTIVE') {
            $request->session()->forget('auth_user_id');

            return redirect()->route('login')->with('error', 'انتهت الجلسة أو تم إيقاف الحساب.');
        }

        $request->attributes->set('currentUser', $user);
        View::share('currentUser', $user);

        return $next($request);
    }
}
