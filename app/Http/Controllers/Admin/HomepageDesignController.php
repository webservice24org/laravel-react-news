<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Homepage\HomepageLayoutCapability;
use App\Domain\Homepage\HomepageLayoutKey;
use App\Domain\Homepage\HomepageLayoutRegistry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateHomepageLayoutSettingRequest;
use App\Models\HomepageLayout;
use App\Models\HomepageSetting;
use App\Services\Frontend\HomepageLayoutConfiguration;
use App\Services\Frontend\HomepageLayoutResolver;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class HomepageDesignController extends Controller
{
    public function index(HomepageLayoutRegistry $registry, HomepageLayoutConfiguration $configuration, HomepageLayoutResolver $resolver): Response
    {
        $setting = HomepageSetting::current();
        $selected = $setting?->activeLayout()->first()?->getRawOriginal('key');
        $designs = [];

        foreach ($registry->all() as $definition) {
            $layout = HomepageLayout::query()->where('key', $definition->key->value)->first();
            $designs[] = [
                'key' => $definition->key->value,
                'name' => $definition->name,
                'description' => $definition->description,
                'capabilities' => array_map(static fn (HomepageLayoutCapability $capability): string => $capability->value, $definition->capabilities),
                'status' => $layout?->getRawOriginal('status') ?? 'missing',
                'settings' => $layout === null ? null : $configuration->resolve($definition->key),
            ];
        }

        return Inertia::render('Admin/HomepageDesigns/Index', [
            'selectionVersion' => $setting?->version,
            'selectedDesign' => $selected,
            'resolvedDesign' => $resolver->resolve()->key->value,
            'availableDesigns' => $designs,
        ]);
    }

    public function updateSettings(UpdateHomepageLayoutSettingRequest $request, HomepageLayoutConfiguration $configuration): RedirectResponse
    {
        $data = $request->validated();
        $configuration->updateSetting(HomepageLayoutKey::from((string) $data['layout']), (string) $data['setting'], (bool) $data['enabled']);

        return redirect()->route('admin.homepage-designs.index')->with('success', 'Homepage configuration saved.');
    }
}
