<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class AdminSpaTest extends TestCase
{
    public function test_admin_spa_routes_render_admin_view(): void
    {
        $this->withoutVite();
        $base = '/'.trim((string) config('sitekit.admin_path', 'nawaf-cp-8492'), '/');
        $routes = [
            $base,
            "{$base}/login",
            "{$base}/leads",
            "{$base}/tasks",
            "{$base}/bookings",
            "{$base}/modules",
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertOk();
            $response->assertSee('admin-root', false);
            $response->assertSee('تعميد CRM', false);
            $response->assertSee($base, false);
        }
    }

    public function test_legacy_admin_and_login_paths_return_404(): void
    {
        $this->withoutVite();

        foreach (['/admin', '/admin/login', '/login', '/manager-login', '/erp'] as $legacyRoute) {
            $this->get($legacyRoute)->assertNotFound();
        }
    }
}
