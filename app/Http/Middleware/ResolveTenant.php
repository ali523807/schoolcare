<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->resolveRouteTenant($request) ?? $this->resolve(strtolower($request->getHost()));

        abort_unless($tenant, 404, 'School not found.');

        return $this->context->run($tenant, fn (): Response => $next($request));
    }

    private function resolveRouteTenant(Request $request): ?Tenant
    {
        $slug = $request->route('school');

        if (! is_string($slug) || $slug === '') {
            return null;
        }

        return Tenant::query()->where('slug', $slug)->where('status', 'active')->first();
    }

    private function resolve(string $host): ?Tenant
    {
        $tenant = Tenant::query()->where('domain', $host)->where('status', 'active')->first();

        if ($tenant) {
            return $tenant;
        }

        foreach (config('tenancy.central_domains') as $centralDomain) {
            $suffix = '.'.strtolower($centralDomain);

            if (str_ends_with($host, $suffix)) {
                $slug = substr($host, 0, -strlen($suffix));

                if ($slug !== '' && ! str_contains($slug, '.')) {
                    return Tenant::query()->where('slug', $slug)->where('status', 'active')->first();
                }
            }
        }

        return null;
    }
}
