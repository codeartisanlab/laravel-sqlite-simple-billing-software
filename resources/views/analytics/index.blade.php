<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Demo Analytics</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="app-bg min-h-screen p-4 sm:p-8">
    <div class="mx-auto max-w-6xl">
        <div class="mb-8">
            <h1 class="text-2xl font-semibold text-slate-900">Demo visit analytics</h1>
            <p class="mt-1 text-sm text-slate-500">Traffic to this deployed billing demo instance.</p>
        </div>

        <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total visits</p>
                <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($stats['total']) }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Today</p>
                <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($stats['today']) }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Last 7 days</p>
                <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($stats['week']) }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Last 30 days</p>
                <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($stats['month']) }}</p>
            </div>
        </div>

        <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Unique sessions</p>
                <p class="mt-2 text-2xl font-semibold text-teal-600">{{ number_format($stats['unique_sessions']) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ number_format($stats['unique_sessions_today']) }} today</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Unique visitors</p>
                <p class="mt-2 text-2xl font-semibold text-teal-600">{{ number_format($stats['unique_visitors']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Estimated by IP hash</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Authenticated</p>
                <p class="mt-2 text-2xl font-semibold text-emerald-600">{{ number_format($stats['authenticated']) }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Guest / logins</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($stats['guest']) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ number_format($stats['logins']) }} login attempts</p>
            </div>
        </div>

        <div class="glass-panel mb-8 p-6">
            <h2 class="text-base font-semibold text-slate-900">Daily visits (last 30 days)</h2>
            @if ($dailyVisits->isEmpty())
                <p class="mt-4 text-sm text-slate-500">No visits recorded yet.</p>
            @else
                <div class="mt-6 space-y-2">
                    @foreach ($dailyVisits as $day)
                        <div class="flex items-center gap-3 text-sm">
                            <span class="w-24 shrink-0 text-slate-500">{{ $day->day }}</span>
                            <div class="h-3 flex-1 overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full bg-teal-500"
                                    style="width: {{ max(4, ($day->total / $maxDaily) * 100) }}%"
                                ></div>
                            </div>
                            <span class="w-10 shrink-0 text-right font-medium text-slate-700">{{ $day->total }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="glass-panel overflow-hidden">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-900">Recent visits</h2>
                <p class="text-sm text-slate-500">Last 50 page requests</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Time</th>
                            <th class="px-5 py-3 font-medium">Path</th>
                            <th class="px-5 py-3 font-medium">Method</th>
                            <th class="px-5 py-3 font-medium">Auth</th>
                            <th class="px-5 py-3 font-medium">User</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentVisits as $visit)
                            <tr class="hover:bg-slate-50/50">
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $visit->visited_at->format('M j, H:i') }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-800">{{ $visit->path }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $visit->method }}</td>
                                <td class="px-5 py-3">
                                    @if ($visit->is_authenticated)
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Yes</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">No</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $visit->user?->email ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-slate-500">No visits recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
