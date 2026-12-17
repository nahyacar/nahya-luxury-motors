<?php

namespace Tests\Feature;

use Tests\TestCase;

class CarPriceFontTest extends TestCase
{
    public function test_car_price_uses_the_bundled_showroom_price_font(): void
    {
        $css = file_get_contents(public_path('css/app.css'));

        $this->assertStringContainsString('font-family: "ShowroomPrice";', $css);
        $this->assertStringContainsString('url("../fonts/rubik-latin.woff2")', $css);
        $this->assertStringContainsString('url("../fonts/rubik-hebrew.woff2")', $css);
        $this->assertStringContainsString('--price-font: "ShowroomPrice"', $css);
        $this->assertMatchesRegularExpression('/\.car-price \.price-value \{[^}]*font-family: var\(--price-font\);/s', $css);
        $this->assertMatchesRegularExpression('/\.price-original \{[^}]*font-family: var\(--price-font\);/s', $css);
        $this->assertFileExists(public_path('fonts/rubik-latin.woff2'));
        $this->assertFileExists(public_path('fonts/rubik-hebrew.woff2'));
        $this->assertFileExists(public_path('fonts/RUBIK-OFL.txt'));
    }
}
