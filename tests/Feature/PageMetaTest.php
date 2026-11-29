<?php

namespace Tests\Feature;

use Tests\TestCase;

class PageMetaTest extends TestCase
{
    public function test_pages_use_the_lapangin_brand_and_an_ico_favicon(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('<title>Masuk - LapangIn</title>', false);
        $response->assertDontSee('- Laravel');
        $response->assertSee('<link rel="icon" type="image/x-icon" href="'.asset('favicon.ico').'">', false);
    }

    public function test_the_favicon_is_a_real_ico_file(): void
    {
        $path = public_path('favicon.ico');

        $this->assertFileExists($path);
        $this->assertGreaterThan(0, filesize($path));
        $this->assertSame("\x00\x00\x01\x00", file_get_contents($path, false, null, 0, 4));
    }
}
