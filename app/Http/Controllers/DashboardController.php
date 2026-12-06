<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $today = Carbon::today();

        $totalProyekBerjalan = Project::where('status_pekerjaan', 'On Progress')->count();
        $totalProyekSelesai = Project::where('status_pekerjaan', 'Completed')->count();
        $pendingReports = Project::where('status_pekerjaan', 'On Progress')
            ->whereDate('deadline_laporan', '<', $today)
            ->count();

        // Khusus Staff: tugas saya (tidak lagi menyaring status pembayaran)
        $tugasSaya = 0;
        $tugasSelesai = 0;
        $totalTugasSaya = 0;
        $laporanMendekatiDeadline = 0;
        $isStaffOnly = $user && $user->hasRole('Staff') && ! $user->hasRole('Supervisor', 'Director');

        if ($isStaffOnly) {
            $tugasSaya = $user->projects()
                ->where('status_pekerjaan', 'On Progress')
                ->count();

            $tugasSelesai = $user->projects()
                ->where('status_pekerjaan', 'Completed')
                ->count();

            $totalTugasSaya = $user->projects()->count();

            $laporanMendekatiDeadline = $user->projects()
                ->where('status_pekerjaan', 'On Progress')
                ->whereDate('deadline_laporan', '<=', $today)
                ->count();
        }

        if ($isStaffOnly) {
            $recentProjects = $user->projects()
                ->with('quotation')
                ->latest('projects.created_at')
                ->take(5)
                ->get();
        } else {
            $recentProjects = Project::with('quotation')
                ->latest()
                ->take(5)
                ->get();
        }

        return view('dashboard.index', compact(
            'user',
            'totalProyekBerjalan',
            'totalProyekSelesai',
            'pendingReports',
            'tugasSaya',
            'tugasSelesai',
            'totalTugasSaya',
            'laporanMendekatiDeadline',
            'recentProjects'
        ));
    }
}
