<?php

namespace DAL\Repositories\Contracts;

use DAL\Models\AuditLog;
use DAL\Models\BranchAgency;
use DAL\Models\Carrier;
use DAL\Models\Role;
use DAL\Models\UserAccount;
use Illuminate\Support\Collection;

interface OrganizationRbacRepositoryInterface
{
    public function getAllCarriers(): Collection;
    public function findCarrierById(int $carrierId): ?Carrier;
    public function getAllAgencies(): Collection;
    public function findAgencyById(int $agencyId): ?BranchAgency;
    public function updateAgencyBalance(int $agencyId, float $delta): BranchAgency;
    public function getAllRoles(): Collection;
    public function findRoleWithPermissions(int $roleId): ?Role;
    public function findUserByUsername(string $username): ?UserAccount;
    public function findUserById(int $userId): ?UserAccount;
    public function getAllUsersWithDetails(): Collection;
    public function updateUserLastLogin(int $userId): void;
    public function userHasPermission(int $userId, string $permCode): bool;
    public function createUserWithEmployee(array $employeeData, array $userData): UserAccount;
    public function createAuditLog(array $data): AuditLog;
    public function getRecentAuditLogs(int $limit = 100): Collection;
}
