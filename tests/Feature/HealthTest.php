<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/health')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->get('/api/does-not-exist')->assertNotFound()->assertJsonStructure(['message']);
    }
}
