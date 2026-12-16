<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureDashboardRequestsAreStateful as Stateful;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Dashboard web (sesi + CSRF) dan aplikasi pasien versi web (/app, Bearer
 * token) berbagi host yang sama; hanya dashboard yang boleh diperlakukan
 * stateful oleh Sanctum (Laravel menonaktifkan cek CSRF saat test, jadi
 * yang diuji adalah keputusan stateful-nya).
 */
class StatefulApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:8000', '192.168.*:8000']]);
    }

    private function request(string $referer, ?string $bearer = null): Request
    {
        $server = ['HTTP_REFERER' => $referer];
        if ($bearer) {
            $server['HTTP_AUTHORIZATION'] = "Bearer {$bearer}";
        }

        return Request::create('/api/login', 'POST', [], [], [], $server);
    }

    public function test_dashboard_pages_are_stateful(): void
    {
        $this->assertTrue(Stateful::fromFrontend($this->request('http://192.168.1.5:8000/healthcare/patients')));
        $this->assertTrue(Stateful::fromFrontend($this->request('http://localhost:8000/healthcare/dashboard')));
    }

    public function test_patient_web_app_is_not_stateful(): void
    {
        $this->assertFalse(Stateful::fromFrontend($this->request('http://192.168.1.5:8000/app/')));
        $this->assertFalse(Stateful::fromFrontend($this->request('http://localhost:8000/app')));
    }

    public function test_bearer_token_requests_are_never_stateful(): void
    {
        $this->assertFalse(Stateful::fromFrontend(
            $this->request('http://localhost:8000/healthcare/dashboard', 'token-uji')
        ));
    }

    public function test_unknown_hosts_are_not_stateful(): void
    {
        $this->assertFalse(Stateful::fromFrontend($this->request('http://evil.example/healthcare')));
    }
}
