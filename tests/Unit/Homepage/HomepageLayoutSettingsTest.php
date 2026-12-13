<?php

namespace Tests\Unit\Homepage;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Domain\Homepage\HomepageLayoutSettings;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class HomepageLayoutSettingsTest extends TestCase
{
    public function test_defaults_and_overrides(): void
    {
        $schema = new HomepageLayoutSettings;
        $this->assertTrue($schema->defaults(HomepageLayoutKey::ClassicNews)['show_lead']);
        $this->assertFalse($schema->resolve(HomepageLayoutKey::ClassicNews, ['show_lead' => false])['show_lead']);
        $this->assertTrue($schema->defaults(HomepageLayoutKey::MagazineEdition)['show_edition_selector']);
        $this->assertTrue($schema->defaults(HomepageLayoutKey::SimpleMagazine)['show_category_navigation']);
        $this->assertTrue($schema->defaults(HomepageLayoutKey::SimpleMagazine)['show_advertisements']);
    }

    public function test_legacy_settings_are_ignored_for_simple_magazine(): void
    {
        $settings = (new HomepageLayoutSettings)->resolve(HomepageLayoutKey::SimpleMagazine, [
            'show_ticker' => false,
            'show_lead' => true,
            'show_edition_selector' => false,
        ]);

        $this->assertSame([
            'show_category_navigation' => true,
            'show_advertisements' => true,
        ], $settings);
    }

    public function test_cross_layout_key_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new HomepageLayoutSettings)->resolve(HomepageLayoutKey::ClassicNews, ['show_edition_selector' => true]);
    }

    public function test_non_boolean_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new HomepageLayoutSettings)->resolve(HomepageLayoutKey::ClassicNews, ['show_lead' => 'false']);
    }
}
