<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_to_healthcare_dashboard(): void
    {
        $this->get('/')->assertRedirect('/healthcare/dashboard');
    }

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get('/healthcare/dashboard')->assertRedirect('/login');
    }

    public function test_guest_cannot_open_healthcare_modules(): void
    {
        foreach (['referrals/incoming', 'referrals/outgoing', 'patients', 'documents', 'services', 'reports'] as $page) {
            $this->get('/healthcare/'.$page)->assertRedirect('/login');
        }
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk');
    }
}
