<?php

namespace App\Http\Middleware;

use App\Models\Team;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TeamMemberCheck
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $teamId = $request->route('team') instanceof Team 
            ? $request->route('team')->id 
            : $request->route('team');

        if ($teamId) {
            $team = Team::find($teamId);
            
            if (!$team || !$team->isMember($request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu takıma erişim yetkiniz yok'
                ], 403);
            }
        }

        return $next($request);
    }
}
