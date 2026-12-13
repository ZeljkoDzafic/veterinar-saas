<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Owners (pets and farms) must find the portal sign-in and the directory from the home page. */
final class HomepageOwnerLinksTest extends TestCase
{
    #[Test]
    public function homePageLinksToOwnerPortalAndDirectory(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString(route('portal.login'), $html);
        $this->assertStringContainsString(route('directory.index'), $html);
        $this->assertStringContainsString(route('directory.pets'), $html);
        $this->assertStringContainsString(route('directory.farmers'), $html);
        $this->assertStringContainsString('/practice', $html, 'staff sign-in stays available');
    }

    #[Test]
    public function newHomepageKeysExistInEveryLocale(): void
    {
        $keys = ['nav_directory', 'owner_login', 'cta_find_vet', 'cta_open_portal', 'cta_find_vet_pets', 'cta_find_vet_farms'];
        foreach (['sr', 'bs', 'hr', 'en', 'sr-Cyrl'] as $locale) {
            foreach ($keys as $key) {
                $this->assertNotSame("app.{$key}", __("app.{$key}", [], $locale), "{$locale} is missing app.{$key}");
            }
        }
    }
}
