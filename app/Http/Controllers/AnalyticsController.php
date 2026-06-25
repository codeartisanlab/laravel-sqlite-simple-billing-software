<?php

namespace App\Http\Controllers;

use App\Models\SiteVisit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        if (! $request->session()->get(config('analytics.session_key'))) {
            return view('analytics.login');
        }

        $now = now();
        $today = $now->copy()->startOfDay();
        $weekAgo = $now->copy()->subDays(7);
        $monthAgo = $now->copy()->subDays(30);

        $stats = [
            'total' => SiteVisit::count(),
            'today' => SiteVisit::where('visited_at', '>=', $today)->count(),
            'week' => SiteVisit::where('visited_at', '>=', $weekAgo)->count(),
            'month' => SiteVisit::where('visited_at', '>=', $monthAgo)->count(),
            'unique_sessions' => SiteVisit::whereNotNull('session_id')->distinct('session_id')->count('session_id'),
            'unique_sessions_today' => SiteVisit::where('visited_at', '>=', $today)->whereNotNull('session_id')->distinct('session_id')->count('session_id'),
            'unique_visitors' => SiteVisit::whereNotNull('ip_hash')->distinct('ip_hash')->count('ip_hash'),
            'authenticated' => SiteVisit::where('is_authenticated', true)->count(),
            'guest' => SiteVisit::where('is_authenticated', false)->count(),
            'logins' => SiteVisit::where('path', '/login')->where('method', 'POST')->count(),
        ];

        $dailyVisits = SiteVisit::query()
            ->select(DB::raw('date(visited_at) as day'), DB::raw('count(*) as total'))
            ->where('visited_at', '>=', $monthAgo)
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $maxDaily = $dailyVisits->max('total') ?: 1;

        $recentVisits = SiteVisit::query()
            ->with('user:id,name,email')
            ->latest('visited_at')
            ->limit(50)
            ->get();

        return view('analytics.index', compact('stats', 'dailyVisits', 'maxDaily', 'recentVisits'));
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! hash_equals((string) config('analytics.password'), $request->input('password'))) {
            return back()->withErrors(['password' => 'Invalid password.']);
        }

        $request->session()->put(config('analytics.session_key'), true);

        return redirect()->route('analytics.index');
    }
}
