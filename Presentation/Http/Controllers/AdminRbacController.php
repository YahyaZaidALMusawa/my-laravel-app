<?php

namespace Presentation\Http\Controllers;

use BLL\Exceptions\BusinessRuleException;
use BLL\Services\AuthAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminRbacController extends Controller
{
    public function __construct(
        private readonly AuthAuditService $authService
    ) {
    }

    public function index(): View
    {
        $carriers = $this->authService->getCarriers();
        $agencies = $this->authService->getAgencies();
        $roles = $this->authService->getRoles();
        $users = $this->authService->getUsers();

        return view('admin.index', compact('carriers', 'agencies', 'roles', 'users'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'AgencyID' => ['required', 'integer'],
            'RoleID' => ['required', 'integer'],
            'FullName' => ['required', 'string', 'max:150'],
            'JobTitle' => ['required', 'string', 'max:100'],
            'Phone' => ['required', 'string', 'max:30'],
            'Email' => ['nullable', 'email'],
            'Username' => ['required', 'string', 'max:60'],
            'Password' => ['required', 'string', 'min:6'],
        ]);

        try {
            $this->authService->registerEmployeeUser(
                $data,
                (int) $request->session()->get('auth_user_id')
            );

            return back()->with('success', 'تم إنشاء حساب الموظف وربطه بالدور الوظيفي بنجاح.');
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function auditLogs(): View
    {
        $logs = $this->authService->getRecentAuditLogs(150);

        return view('admin.audit', compact('logs'));
    }
}
