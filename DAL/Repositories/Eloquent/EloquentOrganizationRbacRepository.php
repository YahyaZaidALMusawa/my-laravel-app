<?php

namespace DAL\Repositories\Eloquent;

use DAL\Models\AuditLog;
use DAL\Models\BranchAgency;
use DAL\Models\Carrier;
use DAL\Models\Employee;
use DAL\Models\Role;
use DAL\Models\UserAccount;
use DAL\Repositories\Contracts\OrganizationRbacRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentOrganizationRbacRepository implements OrganizationRbacRepositoryInterface
{
    public function getAllCarriers(): Collection
    {
        return Carrier::orderBy('CarrierID')->get();
    }

    public function findCarrierById(int $carrierId): ?Carrier
    {
        return Carrier::find($carrierId);
    }

    public function getAllAgencies(): Collection
    {
        return BranchAgency::with('parentCarrier')->orderBy('AgencyID')->get();
    }

    public function findAgencyById(int $agencyId): ?BranchAgency
    {
        return BranchAgency::with('parentCarrier')->find($agencyId);
    }

    public function updateAgencyBalance(int $agencyId, float $delta): BranchAgency
    {
        $agency = BranchAgency::findOrFail($agencyId);
        $agency->CurrentBalance = (float) $agency->CurrentBalance + $delta;
        $agency->save();

        return $agency;
    }

    public function getAllRoles(): Collection
    {
        return Role::with('permissions')->orderBy('RoleID')->get();
    }

    public function findRoleWithPermissions(int $roleId): ?Role
    {
        return Role::with('permissions')->find($roleId);
    }

    public function findUserByUsername(string $username): ?UserAccount
    {
        return UserAccount::with(['employee.agency', 'role.permissions'])
            ->where('Username', $username)
            ->first();
    }

    public function findUserById(int $userId): ?UserAccount
    {
        return UserAccount::with(['employee.agency', 'role.permissions'])
            ->find($userId);
    }

    public function getAllUsersWithDetails(): Collection
    {
        return UserAccount::with(['employee.agency', 'role'])
            ->orderBy('UserID')
            ->get();
    }

    public function updateUserLastLogin(int $userId): void
    {
        UserAccount::where('UserID', $userId)->update(['LastLogin' => now()]);
    }

    public function userHasPermission(int $userId, string $permCode): bool
    {
        $user = UserAccount::with('role.permissions')->find($userId);
        if (! $user || ! $user->role) {
            return false;
        }
        if ($user->role->Scope === 'ADMIN') {
            return true;
        }

        return $user->role->permissions->contains('PermCode', $permCode);
    }

    public function createUserWithEmployee(array $employeeData, array $userData): UserAccount
    {
        $employee = Employee::create($employeeData);

        return UserAccount::create(array_merge($userData, [
            'EmployeeID' => $employee->EmployeeID,
        ]));
    }

    public function createAuditLog(array $data): AuditLog
    {
        return AuditLog::create($data);
    }

    public function getRecentAuditLogs(int $limit = 100): Collection
    {
        return AuditLog::with(['user.employee', 'agency'])
            ->orderByDesc('Timestamp')
            ->limit($limit)
            ->get();
    }
}
