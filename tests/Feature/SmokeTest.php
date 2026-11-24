<?php

namespace Tests\Feature;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Unauthenticated smoke tests. These exercise routing, the login page, and the
 * framework error views without needing a database connection.
 *
 * @internal
 */
final class SmokeTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeaders(['Accept' => 'text/html']);
    }

    public function testHealthEndpointReturnsJson(): void
    {
        $result = $this->get('health');

        $result->assertStatus(200);

        $body = (string) $result->response()->getBody();
        $payload = json_decode($body, true);

        $this->assertIsArray($payload, 'Unexpected health body: ' . $body);
        $this->assertSame('ok', $payload['status'] ?? null);
        $this->assertSame('BPDD', $payload['app'] ?? null);
    }

    public function testRootRedirectsToDashboard(): void
    {
        $this->get('/')->assertRedirectTo(site_url('dashboard'));
    }

    public function testLoginPageRendersWithCsrfToken(): void
    {
        $result = $this->get('login');

        $result->assertStatus(200);
        $result->assertSee('Sign In');
        $result->assertSee('csrf_test_name');
        $result->assertSee('name="username"');
        $result->assertSee('Basilan Provincial Development Data Bank');
    }

    public function testProtectedPageRedirectsToLogin(): void
    {
        $this->get('dashboard')->assertRedirectTo(site_url('login'));
    }

    public function testUnknownRouteIsNotFound(): void
    {
        $this->expectException(PageNotFoundException::class);

        $this->get('no-such-page');
    }

    public function testErrorViewsArePresent(): void
    {
        foreach (['html/error_404.php', 'html/error_exception.php', 'html/production.php', 'cli/error_exception.php'] as $view) {
            $this->assertFileExists(APPPATH . 'Views/errors/' . $view);
        }
    }
}
