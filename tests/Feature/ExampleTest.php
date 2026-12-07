<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_halaman_utama_menampilkan_katalog_publik(): void
    {
        $this->get('/')->assertOk()->assertSee('Menu Warkop');
    }
}
