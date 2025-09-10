<?php

namespace App\Http\Middleware;


use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckDomain
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next,  $prefix)
    {
        if ($prefix == 'default') {

            $username = Auth::guard('web')->user()?->username;
            if (is_null($username)) {
                $username =  Auth::guard('customer')->user()?->user->username;
            }

            // Get the current path
            $path = $request->path();
            $oldPrefix = '/default';
            $newPrefix = '/' . $username;

            // Check if the path starts with the old prefix
            if (strpos($path, ltrim($oldPrefix, '/')) === 0) {
                // Replace the old prefix with the new one
                $newPath = str_replace(ltrim($oldPrefix, '/'), ltrim($newPrefix, '/'), $path);
                // Redirect to the new path
                return redirect($newPath);
            }
        }


        return $next($request);
    }
}
