<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::with(['user.role', 'pelanggan'])->orderByDesc('created_at');

        if ($request->filled('search')) {
            $keyword = trim((string) $request->input('search'));
            $query->where(function ($q) use ($keyword) {
                $q->where('username', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%")
                    ->orWhere('ip_address', 'like', "%{$keyword}%")
                    ->orWhere(fn ($sub) => $sub->where('user_type', 'user')
                        ->whereHas('user', fn ($u) => $u->where('nama_lengkap', 'like', "%{$keyword}%")))
                    ->orWhere(fn ($sub) => $sub->where('user_type', 'pelanggan')
                        ->whereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$keyword}%")));
            });
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        $startDate = $request->input('start_date', $request->input('date_from'));
        $endDate = $request->input('end_date', $request->input('date_to'));

        if (!empty($startDate) && !empty($endDate) && $startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        if (!empty($startDate)) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $logs = $query->paginate(20)->withQueryString();

        $actions = ActivityLog::select('action')
            ->whereNotNull('action')
            ->distinct()
            ->pluck('action')
            ->sortBy(fn ($act) => ActivityLog::labelForAction($act))
            ->values();

        return view('admin.activity-log.index', compact('logs', 'actions', 'startDate', 'endDate'));
    }
}
