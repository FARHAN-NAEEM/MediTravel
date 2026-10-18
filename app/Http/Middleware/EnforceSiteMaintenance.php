<?php

namespace App\Http\Middleware;

use App\Services\SiteMaintenance;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceSiteMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isRecoveryRequest($request)) {
            return $next($request);
        }

        $state = app(SiteMaintenance::class)->state();
        if (! $state['enabled']) {
            return $next($request);
        }

        $headers = ['Retry-After' => '600', 'Cache-Control' => 'no-store, private, max-age=0',
            'X-Frame-Options' => 'DENY', 'X-Content-Type-Options' => 'nosniff'];

        if ($request->expectsJson()) {
            return response()->json(['message' => $state['message'], 'maintenance' => true], 503, $headers);
        }

        return response()->view('maintenance', ['message' => $state['message']], 503, $headers);
    }

    private function isRecoveryRequest(Request $request): bool
    {
        if ($request->is('admin', 'admin/*')) {
            return true;
        }

        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            if ($request->is('up', 'livewire/livewire.js', 'livewire/livewire.min.js')) {
                return true;
            }
        }

        if (! $request->isMethod('POST') || ! $request->is('livewire/update')) {
            return false;
        }

        $components = $request->input('components');
        if (! is_array($components) || $components === []) {
            return false;
        }

        // Livewire verifies the signed snapshots and authorizes each component next.
        // Only admin-origin updates may reach it; public/stale components stay blocked.
        foreach ($components as $component) {
            $snapshot = $component['snapshot'] ?? null;
            $snapshot = is_string($snapshot) ? json_decode($snapshot, true) : null;
            $path = $snapshot['memo']['path'] ?? null;
            if (! is_string($path) || ($path !== 'admin' && ! str_starts_with($path, 'admin/'))) {
                return false;
            }
        }

        return true;
    }
}
