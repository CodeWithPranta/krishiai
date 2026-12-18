<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_spa_origin_is_allowed_to_make_cross_origin_requests(): void
    {
        $this->call('OPTIONS', '/api/medicines', [], [], [], $this->transformHeadersToServerVars([
            'Origin' => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'POST',
        ]))
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }

    public function test_unknown_origins_are_not_echoed_back(): void
    {
        // With a single configured origin the CORS layer always answers with
        // that origin (never the request's own), so the browser blocks the
        // unknown origin because the values do not match.
        $response = $this->call('OPTIONS', '/api/medicines', [], [], [], $this->transformHeadersToServerVars([
            'Origin' => 'https://unknown.example.com',
            'Access-Control-Request-Method' => 'POST',
        ]))
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');

        $this->assertNotSame(
            'https://unknown.example.com',
            $response->headers->get('Access-Control-Allow-Origin'),
        );
    }

    public function test_a_simple_cross_origin_get_receives_cors_headers(): void
    {
        $this->getJson('/api/medicines', ['Origin' => 'http://localhost:5173'])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }
}
