<?php

namespace BLL\Services;

use BLL\Exceptions\AuthorizationException;
use BLL\Exceptions\BusinessRuleException;
use DAL\DataAccessSettings;
use DAL\Models\UserAccount;
use DAL\Repositories\Contracts\OrganizationRbacRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class AuthAuditService
{
    public function __construct(
        private readonly OrganizationRbacRepositoryInterface $orgRepo
    ) {
    }

    public function authenticate(string $username, string $password): UserAccount
    {
        $user = $this->orgRepo->findUserByUsername($username);

        if (! $user || ! Hash::check($password, $user->PasswordHash)) {
            throw new AuthorizationException('اسم المستخدم أو كلمة المرور غير صحيحة.');
        }

        if ($user->Status !== 'ACTIVE') {
            throw new AuthorizationException('هذا الحساب موقوف. يرجى مراجعة مسؤول النظام.');
        }

        $this->orgRepo->updateUserLastLogin($user->UserID);

        $this->logAction(
            $user->UserID,
            $user->employee?->AgencyID,
            'UserAccounts',
            $user->UserID,
            'LOGIN',
            null,
            ['Username' => $user->Username]
        );

        return $user;
    }

    public function getUserById(int $userId): ?UserAccount
    {
        return $this->orgRepo->findUserById($userId);
    }

    public function ensurePermission(int $userId, string $permCode): void
    {
        if (! $this->orgRepo->userHasPermission($userId, $permCode)) {
            throw new AuthorizationException("ليس لديك الصلاحية الكافية لتنفيذ هذا الإجراء ({$permCode}).");
        }
    }

    public function logAction(
        ?int $userId,
        ?int $agencyId,
        string $entityName,
        int $recordId,
        string $action,
        ?array $oldJson = null,
        ?array $newJson = null
    ): void {
        $this->orgRepo->createAuditLog([
            'UserID' => $userId,
            'AgencyID' => $agencyId,
            'EntityName' => $entityName,
            'RecordID' => $recordId,
            'Action' => $action,
            'OldJSON' => $oldJson,
            'NewJSON' => $newJson,
            'Timestamp' => now(),
        ]);
    }

    public function getCarriers(): Collection
    {
        return $this->orgRepo->getAllCarriers();
    }

    public function getAgencies(): Collection
    {
        return $this->orgRepo->getAllAgencies();
    }

    public function getRoles(): Collection
    {
        return $this->orgRepo->getAllRoles();
    }

    public function getUsers(): Collection
    {
        return $this->orgRepo->getAllUsersWithDetails();
    }

    public function getRecentAuditLogs(int $limit = 100): Collection
    {
        return $this->orgRepo->getRecentAuditLogs($limit);
    }

    public function registerEmployeeUser(array $data, int $actorUserId): UserAccount
    {
        $this->ensurePermission($actorUserId, 'users.manage');

        if ($this->orgRepo->findUserByUsername($data['Username'])) {
            throw new BusinessRuleException('اسم المستخدم مسجل مسبقاً.');
        }

        return DataAccessSettings::transaction(function () use ($data, $actorUserId) {
            $account = $this->orgRepo->createUserWithEmployee(
                [
                    'AgencyID' => $data['AgencyID'],
                    'FullName' => $data['FullName'],
                    'JobTitle' => $data['JobTitle'],
                    'Phone' => $data['Phone'],
                    'Email' => $data['Email'] ?? null,
                    'HireDate' => now()->toDateString(),
                    'IsActive' => true,
                ],
                [
                    'RoleID' => $data['RoleID'],
                    'Username' => $data['Username'],
                    'PasswordHash' => Hash::make($data['Password']),
                    'Status' => 'ACTIVE',
                ]
            );

            $actor = $this->orgRepo->findUserById($actorUserId);
            $this->logAction(
                $actorUserId,
                $actor?->employee?->AgencyID,
                'UserAccounts',
                $account->UserID,
                'CREATE',
                null,
                ['Username' => $account->Username, 'RoleID' => $account->RoleID]
            );

            return $account;
        });
    }
}
