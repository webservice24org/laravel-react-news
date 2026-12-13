<?php

namespace App\Services\Frontend;

use App\Domain\Homepage\HomepageLayoutDefinition;
use App\Domain\Homepage\HomepageLayoutRegistry;
use App\Domain\Homepage\HomepageLayoutStatus;
use App\Models\HomepageSetting;
use Illuminate\Support\Facades\View;

final class HomepageLayoutResolver
{
    public function __construct(private readonly HomepageLayoutRegistry $registry) {}

    public function resolve(): HomepageLayoutDefinition
    {
        $layout = HomepageSetting::query()->useWritePdo()->find(HomepageSetting::SINGLETON_ID)?->activeLayout()->useWritePdo()->first();

        if ($layout === null || $layout->getRawOriginal('status') !== HomepageLayoutStatus::Ready->value) {
            return $this->registry->default();
        }

        $key = $layout->getRawOriginal('key');
        $definition = is_string($key) ? $this->registry->find($key) : null;

        if ($definition === null || ! View::exists($definition->view)) {
            return $this->registry->default();
        }

        return $definition;
    }
}
