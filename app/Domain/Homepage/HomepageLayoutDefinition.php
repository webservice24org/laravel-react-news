<?php

declare(strict_types=1);

namespace App\Domain\Homepage;

final readonly class HomepageLayoutDefinition
{
    /** @param list<HomepageLayoutCapability> $capabilities */
    public function __construct(
        public HomepageLayoutKey $key,
        public string $name,
        public string $description,
        public string $view,
        public HomepageLayoutStatus $initialStatus,
        public array $capabilities,
    ) {}

    public function supports(HomepageLayoutCapability $capability): bool
    {
        return in_array($capability, $this->capabilities, true);
    }
}
