<?php

declare(strict_types=1);

namespace App\Domain\Homepage;

final class HomepageLayoutRegistry
{
    public function default(): HomepageLayoutDefinition
    {
        return $this->get(HomepageLayoutKey::ClassicNews);
    }

    public function get(HomepageLayoutKey $key): HomepageLayoutDefinition
    {
        return match ($key) {
            HomepageLayoutKey::ClassicNews => new HomepageLayoutDefinition(
                key: $key,
                name: 'Classic News',
                description: 'Existing lead news and dynamic category sections.',
                view: 'frontend.home',
                initialStatus: HomepageLayoutStatus::Ready,
                capabilities: [
                    HomepageLayoutCapability::Builder,
                    HomepageLayoutCapability::LeadDesign,
                    HomepageLayoutCapability::Advertisements,
                ],
            ),
            HomepageLayoutKey::MagazineEdition => new HomepageLayoutDefinition(
                key: $key,
                name: 'Magazine Edition',
                description: 'Edition-based news with category navigation and advertisements.',
                view: 'frontend.homepages.magazine-edition',
                initialStatus: HomepageLayoutStatus::Draft,
                capabilities: [
                    HomepageLayoutCapability::Builder,
                    HomepageLayoutCapability::EditionSelector,
                    HomepageLayoutCapability::Advertisements,
                ],
            ),
            HomepageLayoutKey::SimpleMagazine => new HomepageLayoutDefinition(
                key: $key,
                name: 'Simple Magazine',
                description: 'Circular category navigation with magazine advertisements.',
                view: 'frontend.homepages.simple-magazine',
                initialStatus: HomepageLayoutStatus::Ready,
                capabilities: [
                    HomepageLayoutCapability::Builder,
                    HomepageLayoutCapability::Advertisements,
                ],
            ),
        };
    }

    public function find(string $key): ?HomepageLayoutDefinition
    {
        $registered = HomepageLayoutKey::tryFrom($key);

        return $registered === null ? null : $this->get($registered);
    }

    /** @return list<HomepageLayoutDefinition> */
    public function all(): array
    {
        return array_map($this->get(...), HomepageLayoutKey::cases());
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_map(
            static fn (HomepageLayoutKey $key): string => $key->value,
            HomepageLayoutKey::cases(),
        );
    }
}
