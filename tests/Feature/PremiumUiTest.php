<?php

namespace Tests\Feature;

use Tests\TestCase;

class PremiumUiTest extends TestCase
{
    public function test_premium_design_system_is_present(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('--sr-grad', $css);
        $this->assertStringContainsString('.sr-bottom-nav', $css);
        $this->assertStringContainsString('.sr-planner-band', $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);
    }

    public function test_home_and_layout_have_premium_entry_points(): void
    {
        $home = file_get_contents(resource_path('views/home.blade.php'));
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString('sr-hero-search', $home);
        $this->assertStringContainsString('sr-marquee', $home);
        $this->assertStringContainsString("route('planner.create')", $layout);
        $this->assertStringContainsString('sr-bottom-nav', $layout);
    }
}
