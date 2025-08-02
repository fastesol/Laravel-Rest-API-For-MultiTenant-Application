<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;

class SetTenantFromHeader
{
    public function handle(Request $request, Closure $next)
    {
        $tenantId = $request->header('X-Tenant-ID');

        // Check if the route matches tenants/{id} for GET, PUT, DELETE
        if (! $tenantId) {
            $route = $request->route();
            if ($route) {
                $routeName = $route->getName();
                $routeUri = $route->uri();
                $routeMethods = $route->methods();
                if (
                    preg_match('#/tenants/\{id\}$#', $routeUri)
                    && in_array($request->method(), ['GET', 'PUT', 'DELETE'])
                ) {
                    $tenantId = $route->parameter('id');
                }
            }
        }

        if (! $tenantId) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant header missing',
            ], 400);
        }

        $tenant = Tenant::find($tenantId);
        if (! $tenant) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant not found',
            ], 404);
        }

        // Make sure the loggedin user has the access to the tenant
        $user = $request->user();
        if (! $user || ! $user->tenants()->where('tenants.id', $tenant->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'User does not have access to this tenant',
            ], 403);
        }
        
        app()->instance('currentTenant', $tenant);
        return $next($request);
    }
}
