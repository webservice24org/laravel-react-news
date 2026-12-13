<?php

declare(strict_types=1);

namespace Tests\Unit\Homepage;

use App\Domain\Homepage\HomepageLayoutCapability as Capability;
use App\Domain\Homepage\HomepageLayoutKey as Key;
use App\Domain\Homepage\HomepageLayoutRegistry;
use App\Domain\Homepage\HomepageLayoutStatus as Status;
use PHPUnit\Framework\TestCase;

final class HomepageLayoutRegistryTest extends TestCase
{
    public function test_registry_has_exact_initial_keys(): void
    {
        $registry = new HomepageLayoutRegistry;
        self::assertSame(['classic-news', 'magazine-edition', 'simple-magazine'], $registry->keys());
        self::assertSame(Key::cases(), array_map(static fn ($layout) => $layout->key, $registry->all()));
    }

    public function test_classic_is_default_and_preserves_existing_view(): void
    {
        $layout = (new HomepageLayoutRegistry)->default();
        self::assertSame(Key::ClassicNews, $layout->key);
        self::assertSame('frontend.home', $layout->view);
        self::assertSame(Status::Ready, $layout->initialStatus);
        self::assertTrue($layout->supports(Capability::LeadDesign));
        self::assertFalse($layout->supports(Capability::EditionSelector));
    }

    public function test_magazine_is_draft_with_explicit_view(): void
    {
        $layout = (new HomepageLayoutRegistry)->get(Key::MagazineEdition);
        self::assertSame('frontend.homepages.magazine-edition', $layout->view);
        self::assertSame(Status::Draft, $layout->initialStatus);
        self::assertTrue($layout->supports(Capability::EditionSelector));
        self::assertFalse($layout->supports(Capability::LeadDesign));
    }

    public function test_simple_magazine_is_ready_with_its_own_view(): void
    {
        $layout = (new HomepageLayoutRegistry)->get(Key::SimpleMagazine);
        self::assertSame('frontend.homepages.simple-magazine', $layout->view);
        self::assertSame(Status::Ready, $layout->initialStatus);
        self::assertTrue($layout->supports(Capability::Advertisements));
    }

    public function test_unknown_and_path_like_keys_are_rejected(): void
    {
        $registry = new HomepageLayoutRegistry;
        foreach (['', 'CLASSIC-NEWS', ' classic-news', '../home', 'frontend.home', 'unknown'] as $key) {
            self::assertNull($registry->find($key));
        }
    }

    public function test_all_layouts_support_builder_and_advertisements(): void
    {
        $registry = new HomepageLayoutRegistry;
        foreach ($registry->all() as $layout) {
            self::assertEquals($layout, $registry->find($layout->key->value));
            self::assertTrue($layout->supports(Capability::Builder));
            self::assertTrue($layout->supports(Capability::Advertisements));
        }
    }
}
