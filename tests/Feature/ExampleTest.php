<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The root path is a convenience redirect into the login screen, so an
     * unauthenticated visitor gets a redirect rather than a rendered page.
     */
    public function test_the_root_path_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}