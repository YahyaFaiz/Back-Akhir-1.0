<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Report;
use App\Models\Geofence;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $allowedNames = $user->getAllowedGeofenceNames();

        // 1. Admin count
        $adminQuery = User::whereIn('role', User::ADMIN_ROLES);
        if ($allowedNames !== null) {
            $adminQuery->visibleTo($user);
        }
        $totalAdmin = $adminQuery->count();

        // 2. Reports
        $reportQuery = Report::query();
        if ($allowedNames !== null) {
            $reportQuery->whereIn('status_geofence', $allowedNames);
        }
        
        $totalLaporanCount = $reportQuery->count();
        $pendingCount = (clone $reportQuery)->where('status', 'Menunggu')->count();
        
        $reports = $reportQuery->get()->map(function ($report) {
            return [
                'id' => $report->id,
                'judul' => $report->judul,
                'lokasi' => $report->lokasi_fisik,
                'status' => $report->status,
                'lat' => (float)$report->lat,
                'lng' => (float)$report->lng,
                'kategori' => $report->kategori,
            ];
        });

        // 3. Geofences count & real-time online sessions count
        $geofenceQuery = Geofence::query();
        if ($allowedNames !== null) {
            $geofenceQuery->whereIn('nama', $allowedNames);
        }
        $geofenceCount = $geofenceQuery->count();

        $onlineThreshold = now()->subMinutes(5)->getTimestamp();
        $visibleAdminIds = (clone $adminQuery)->pluck('id');
        $onlineCount = DB::table('sessions')
            ->whereNotNull('user_id')
            ->whereIn('user_id', $visibleAdminIds)
            ->where('last_activity', '>=', $onlineThreshold)
            ->distinct()
            ->count('user_id');

        $statsData = [
            'totalAdmin' => $totalAdmin,
            'totalLaporan' => $totalLaporanCount,
            'pendingCount' => $pendingCount,
            'onlineCount' => $onlineCount,
            'geofenceCount' => $geofenceCount,
        ];

        // 4. Audit Trail Logs
        $logsQuery = ActivityLog::with('user')->orderBy('created_at', 'desc')->take(20);
        if ($allowedNames !== null) {
            $logsQuery->whereHas('user', function($q) use ($user) {
                $q->visibleTo($user);
            });
        }
        
        $logs = $logsQuery->get()->map(function($log) {
            $katClass = match(strtoupper($log->category)) {
                'MODERASI' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-950/40 dark:text-amber-400',
                'SPASIAL', 'GEOFENCE' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-950/40 dark:text-indigo-400',
                'AKSES', 'LOGIN' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/40 dark:text-emerald-400',
                'ASET', 'SPK BMN' => 'bg-purple-50 text-purple-700 ring-purple-600/20 dark:bg-purple-950/40 dark:text-purple-400',
                default => 'bg-neutral-50 text-neutral-700 ring-neutral-600/20 dark:bg-neutral-950/40 dark:text-neutral-400',
            };
            return [
                'id' => $log->id,
                'waktu' => $log->created_at->diffForHumans(),
                'kategori' => '[' . strtoupper($log->category) . ']',
                'katClass' => $katClass,
                'user' => $log->user->name ?? 'System',
                'aksi' => $log->action,
            ];
        });

        // 5. Untan zone for map bounds/polygon (global)
        $untanZone = Geofence::where('scope', 'UNTAN')->first();
        $untanPolygon = $untanZone && $untanZone->coordinates 
            ? (is_string($untanZone->coordinates) ? json_decode($untanZone->coordinates, true) : $untanZone->coordinates) 
            : null;

        return view('dashboard', [
            'statsData' => $statsData,
            'reportsData' => $reports,
            'logsData' => $logs,
            'untanPolygon' => $untanPolygon,
        ]);
    }
}
