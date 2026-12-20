<?php

namespace App\Config;

class PermissionConfig
{
    // Role Constants
    public const SUPER_ADMIN    = 'Super Admin';
    public const ADMIN          = 'Admin';
    public const OPERATOR_TU    = 'Operator';       // Operator / Operator/TU
    public const KEPALA_SEKOLAH = 'Kepala Sekolah'; // Hanya menyetujui dokumen

    // List of valid roles
    public const ALL_ROLES = [
        self::SUPER_ADMIN,
        self::ADMIN,
        self::OPERATOR_TU,
        self::KEPALA_SEKOLAH,
    ];

    /**
     * Single Source of Truth: Role & Permission Matrix
     */
    public const MATRIX = [
        // Dashboard
        'dashboard.view' => [
            self::SUPER_ADMIN, self::ADMIN, self::OPERATOR_TU, self::KEPALA_SEKOLAH
        ],

        // Document Management
        'documents.view' => [
            self::SUPER_ADMIN, self::ADMIN, self::OPERATOR_TU, self::KEPALA_SEKOLAH
        ],
        'documents.upload' => [
            self::SUPER_ADMIN, self::ADMIN, self::OPERATOR_TU
        ],
        'documents.approve' => [
            self::SUPER_ADMIN, self::KEPALA_SEKOLAH
        ],
        'documents.stamp' => [
            self::SUPER_ADMIN, self::ADMIN, self::OPERATOR_TU
        ],
        'documents.edit' => [
            self::SUPER_ADMIN, self::ADMIN
        ],
        'documents.delete' => [
            self::SUPER_ADMIN
        ],
        'documents.download' => [
            self::SUPER_ADMIN, self::ADMIN, self::OPERATOR_TU, self::KEPALA_SEKOLAH
        ],
        'documents.print' => [
            self::SUPER_ADMIN, self::ADMIN, self::OPERATOR_TU
        ],

        // Standalone Modules
        'upload.page' => [
            self::SUPER_ADMIN, self::ADMIN, self::OPERATOR_TU
        ],
        'batch_upload.page' => [
            self::SUPER_ADMIN, self::OPERATOR_TU
        ],
        'ocr_review.page' => [
            self::SUPER_ADMIN
        ],
        'blockchain.page' => [
            self::SUPER_ADMIN
        ],
        'activity.view' => [
            self::SUPER_ADMIN, self::ADMIN, self::OPERATOR_TU, self::KEPALA_SEKOLAH
        ],
        'users.manage' => [
            self::SUPER_ADMIN
        ],
        'settings.manage' => [
            self::SUPER_ADMIN
        ],
    ];

    /**
     * Normalize role string (handles variants and legacy names)
     */
    public static function normalizeRole(?string $role): string
    {
        if (!$role) {
            return self::OPERATOR_TU;
        }
        $r = trim($role);
        if ($r === 'Operator/TU' || $r === 'Operator TU' || $r === 'TU') {
            return self::OPERATOR_TU;
        }
        if ($r === 'Kepala Sekolah' || $r === 'Kepsek' || $r === 'Guru' || $r === 'Guru-Guru' || $r === 'Guru Guru' || $r === 'Staff' || $r === 'staff') {
            return self::KEPALA_SEKOLAH;
        }
        return $r;
    }

    /**
     * Check if a given role has a specific permission
     */
    public static function hasPermission(?string $role, string $permission): bool
    {
        $normalized = self::normalizeRole($role);
        
        // Super Admin gets unrestricted access
        if ($normalized === self::SUPER_ADMIN) {
            return true;
        }

        $allowedRoles = self::MATRIX[$permission] ?? [];
        return in_array($normalized, $allowedRoles, true);
    }

    /**
     * Helper to check permission for currently logged-in admin
     */
    public static function can(string $permission): bool
    {
        $currentRole = session('admin_role', self::OPERATOR_TU);
        return self::hasPermission($currentRole, $permission);
    }

    /**
     * Scope document query based on logged-in user role
     */
    public static function scopeDocumentQuery($query)
    {
        // Super Admin, Admin, Operator/TU, Kepala Sekolah can view documents
        return $query;
    }

    /**
     * Scope activity log query based on logged-in user role
     */
    public static function scopeActivityQuery($query)
    {
        $role  = self::normalizeRole(session('admin_role'));
        $email = session('admin_email');

        if (in_array($role, [self::KEPALA_SEKOLAH, self::OPERATOR_TU], true)) {
            // Kepala Sekolah & Operator can only view their own activity logs
            return $query->where('user_email', $email);
        }

        // Super Admin, Admin view all activity logs
        return $query;
    }
}
