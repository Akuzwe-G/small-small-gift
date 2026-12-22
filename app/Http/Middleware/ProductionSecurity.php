<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductionSecurity
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production')) {
            abort_unless(in_array(config('database.default'), ['pgsql', 'mysql'], true), 503);
            abort_unless(in_array(config('session.driver'), ['database', 'redis'], true) && in_array(config('cache.default'), ['database', 'redis'], true), 503);
            abort_if(config('gift.send_mail') && config('mail.default') !== 'smtp', 503);
            if (! $request->is('up')) {
                $url = config('app.url');
                abort_unless(parse_url($url, PHP_URL_SCHEME) === 'https', 503);
                abort_unless($request->getHost() === parse_url($url, PHP_URL_HOST), 400);
                if (! $request->isSecure()) {
                    return redirect()->away(rtrim($url, '/').$request->getRequestUri(), 308);
                }
            }
        }

        return $next($request);
    }
}
