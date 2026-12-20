<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminOverviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Trang Tổng quan của quản trị trường. Vai trò do route (EnsureRole); số liệu theo trường của người đăng nhập. */
final class DashboardController extends Controller
{
    public function __invoke(Request $request, AdminOverviewService $overview): View
    {
        return view('admin.dashboard.index', [
            'd' => $overview->build($request->user()->school_id),
        ]);
    }
}
