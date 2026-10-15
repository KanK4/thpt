<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lớp phân quyền thứ nhất: chỉ cho các vai trò được liệt kê đi tiếp (không đạt thì 403).
 * Dùng trong route: ->middleware(EnsureRole::allow(Role::Student, Role::Guardian)).
 */
class EnsureRole
{
    /** Sinh chuỗi middleware kèm tham số, tránh gõ tay giá trị vai trò dễ sai (ví dụ 'parent'). */
    public static function allow(Role ...$roles): string
    {
        return self::class.':'.implode(',', array_map(static fn (Role $role): string => $role->value, $roles));
    }

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = array_map(Role::from(...), $roles);

        abort_unless($request->user()?->hasRole(...$allowed), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
