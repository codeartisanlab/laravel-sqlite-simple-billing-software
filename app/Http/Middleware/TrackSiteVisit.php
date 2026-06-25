<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackSiteVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldSkip($request)) {
            $this->recordVisit($request);
        }

        return $next($request);
    }

    protected function shouldSkip(Request $request): bool
    {
        $path = $request->path();

        if ($path === 'up') {
            return true;
        }

        $analyticsPath = trim(config('analytics.path', 'internal/demo-stats'), '/');

        if ($path === $analyticsPath || str_starts_with($path, $analyticsPath.'/')) {
            return true;
        }

        if (str_starts_with($path, 'build/') || str_starts_with($path, 'storage/')) {
            return true;
        }

        return false;
    }

    protected function recordVisit(Request $request): void
    {
        $ip = $request->ip() ?? 'unknown';

        SiteVisit::create([
            'visited_at' => now(),
            'path' => '/'.$request->path(),
            'method' => $request->method(),
            'session_id' => $request->session()->getId(),
            'user_id' => $request->user()?->id,
            'ip_hash' => hash('sha256', $ip),
            'user_agent' => substr((string) $request->userAgent(), 0, 512),
            'is_authenticated' => $request->user() !== null,
        ]);
    }
}
