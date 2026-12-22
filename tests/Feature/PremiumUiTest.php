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

    public function test_purple_brand_former_font_is_locked_and_ai_is_special(): void
    {
        // Peace: purple colour he prefers + former Instrument Sans font, upgraded easy design.
        $css = file_get_contents(resource_path('css/app.css'));
        foreach (['#faf6ef', '#150826', '#2a1150', '#7c3aed', '#ff5a3c', '#ff3d7e', '#ffb03a', 'Instrument Sans', '.sr-ai-hero', '.sr-ai-builds'] as $brand) {
            $this->assertStringContainsString($brand, $css);
        }
        foreach (['#285548', '#1e4439', 'Fraunces'] as $premiumBrand) {
            $this->assertStringNotContainsString($premiumBrand, $css);
        }
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringNotContainsString('Fraunces', $layout);
        $this->assertStringContainsString('Instrument+Sans', $layout);
        $planner = file_get_contents(resource_path('views/planner/create.blade.php'));
        $this->assertStringContainsString('sr-ai-hero', $planner);
        $this->assertStringContainsString('photo-1492684223066-81342ee5ff30', $planner);
        $this->assertStringContainsString('photo-1511795409834-ef04bbd61622', $planner);
        $this->assertStringContainsString('photo-1464366400600-7168b8af9bc3', $planner);
        $home = file_get_contents(resource_path('views/home.blade.php'));
        $this->assertStringContainsString('photo-1506157786151-b8491531f063', $home);
    }
}
