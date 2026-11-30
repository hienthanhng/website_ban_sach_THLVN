<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Kiểm tra đăng nhập + phân quyền theo vai trò.
 * Session lưu: ['id' => int, 'name' => string, 'role' => string]
 */
final class Auth
{
    public const KHACH_HANG = 'khach_hang';
    public const NHAN_VIEN  = 'nhan_vien';
    public const QUAN_TRI   = 'quan_tri_vien';

    public static function check(): bool
    {
        return Session::get('user') !== null;
    }

    public static function user(): ?array
    {
        return Session::get('user');
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user', $user);
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    public static function hasRole(string ...$roles): bool
    {
        return self::check() && in_array(self::user()['role'] ?? '', $roles, true);
    }
}
