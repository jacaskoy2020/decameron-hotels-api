<?php

namespace Tests\Feature;

use Tests\TestCase;

class OpenApiDocsTest extends TestCase
{
    public function test_swagger_ui_and_openapi_spec_are_available(): void
    {
        $this->get('/api/docs')
            ->assertOk()
            ->assertSee('SwaggerUIBundle', false);

        $this->assertFileExists(public_path('docs/openapi.yaml'));
    }
}
