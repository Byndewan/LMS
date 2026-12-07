<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use App\Models\User;

class Role
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next,$role): Response
    {
        // if($request->user()->role !== $role){
        //     return redirect('dashboard');
        // }

        // An admin switched this account off: end the session right away.
        if (Auth::check() && (string) $request->user()->status !== '1') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with([
                'message' => 'Your account is inactive.',
                'alert-type' => 'error',
            ]);
        }

        // "Online" status: write last_seen at most once a minute per user, not an UPDATE on every request.
        if(Auth::check()) {
            $onlineKey = 'user-is-online' . Auth::id();
            if (! Cache::has($onlineKey)) {
                Cache::put($onlineKey, true, Carbon::now()->addMinute());
                User::whereKey(Auth::id())->update(['last_seen' => Carbon::now()]);
            }
        }

        $userRole = $request->user()->role;
        if ($userRole === 'user' && $role !== 'user') {
            return redirect('dashboard');
        } elseif ($userRole === 'admin' && $role === 'user') {
            return redirect('/admin/dashboard');
        } elseif ($userRole === 'instructor' && $role === 'user') {
            return redirect('/instructor/dashboard');
        } elseif ($userRole === 'admin' && $role === 'instructor') {
            return redirect('/admin/dashboard');
        } elseif ($userRole === 'instructor' && $role === 'admin') {
            return redirect('/instructor/dashboard');
        }    
        
        return $next($request);
    }
}
