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

    public function test_live_palette_is_locked_and_ai_is_special(): void
    {
        // Peace prefers the colour currently live (pre-c3): AI polish
        // must reuse the live palette/font/pictures exactly.
        $css = file_get_contents(resource_path('css/app.css'));
        foreach (['#faf6ef', '#150826', '#2a1150', '#ff5a3c', '#7c3aed', '#ffb03a', 'Fraunces', 'Instrument Sans', '.sr-ai-hero', '.sr-ai-builds'] as $brand) {
            $this->assertStringContainsString($brand, $css);
        }
        // AI hero gradient is the live .sr-page-hero gradient, unchanged:
        // ink -> plum 55% -> violet, no pink end, no preview-only hexes.
        $this->assertStringContainsString(
            '.sr-ai-hero{position:relative;overflow:hidden;border-radius:2.2rem;padding:clamp(2rem,6vw,4rem);margin-bottom:1.6rem;color:#fff;background:radial-gradient(30rem 18rem at 100% 0%,rgb(255 176 58 / .5),transparent 60%),linear-gradient(120deg,var(--sr-ink),var(--sr-plum) 55%,var(--sr-violet))',
            $css
        );
        $this->assertStringNotContainsString('#b97a00', $css);
        $this->assertStringNotContainsString('#6b4400', $css);
        // Planner pictures are the live home pictures only.
        $planner = file_get_contents(resource_path('views/planner/create.blade.php'));
        $this->assertStringContainsString('sr-ai-hero', $planner);
        $this->assertStringContainsString('photo-1506157786151-b8491531f063', $planner);
        $this->assertStringContainsString('photo-1492684223066-81342ee5ff30', $planner);
        $this->assertStringNotContainsString('photo-1511795409834-ef04bbd61622', $planner);
        $this->assertStringNotContainsString('photo-1464366400600-7168b8af9bc3', $planner);
        $home = file_get_contents(resource_path('views/home.blade.php'));
        $this->assertStringContainsString('photo-1506157786151-b8491531f063', $home);
    }
}
