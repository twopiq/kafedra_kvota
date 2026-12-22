<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecordRequestStats
{
    public function handle(Request $request, Closure $next)
    {
        $request->attributes->set('t0', microtime(true));

        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        if ($request->is('up') || $request->is('kafedra/*/rasm')) {
            return;
        }
        $ms = (int) round((microtime(true) - $request->attributes->get('t0', microtime(true))) * 1000);
        $err = $response->getStatusCode() >= 500 ? 1 : 0;
        $hour = now()->startOfHour()->format('Y-m-d H:i:s');

        try {
            $q = fn () => DB::table('request_stats')->where('hour', $hour)->update([
                'hits' => DB::raw('hits + 1'), 'errors' => DB::raw('errors + '.$err),
                'total_ms' => DB::raw('total_ms + '.$ms),
                'max_ms' => DB::raw('CASE WHEN max_ms < '.$ms.' THEN '.$ms.' ELSE max_ms END'),
            ]);
            if (! $q()) {
                try {
                    DB::table('request_stats')->insert(['hour' => $hour, 'hits' => 0, 'errors' => 0, 'total_ms' => 0, 'max_ms' => 0]);
                } catch (\Throwable $e) {
                    // boshqa so'rov bir vaqtda yaratgan
                }
                $q();
            }
            if (random_int(1, 200) === 1) {
                DB::table('request_stats')->where('hour', '<', now()->subDays(3))->delete();
            }
        } catch (\Throwable $e) {
            // statistika xatosi saytni to'xtatmasin
        }
    }
}
