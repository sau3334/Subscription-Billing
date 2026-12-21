<?php

namespace App\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MerchantKey implements \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept','application/json');
        $key = $request->bearerToken();
        $tenant = $key ? DB::table('merchants')->where('key_hash', hash('sha256',$key))->first() : null;
        abort_unless($tenant, 401);
        abort_if($request->route('merchant') !== null && (string)$tenant->id !== $request->route('merchant'), 404);
        $request->attributes->set('tenant', $tenant);
        return $next($request);
    }
}
