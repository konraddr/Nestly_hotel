<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Strona główna przekierowuje do katalogu obiektów.
     */
    public function test_the_home_page_redirects_to_the_catalog(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/hotels');
    }
}
