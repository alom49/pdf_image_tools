<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Services\Auth;

class AuthMiddleware
{
    public static function requireAdmin(): array
    {
        $admin = Auth::user();
        if (!$admin) {
            flash('error', 'Please sign in to access the admin dashboard.');
            redirect('/admin/login');
        }
        return $admin;
    }
}
