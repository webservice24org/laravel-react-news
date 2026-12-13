<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Advertisement\AdvertisementPlacements;
use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AdvertisementAssignmentController extends Controller
{
    /*
    public function index()
    {
        $ads = Advertisement::with(['categories','subCategories'])
            ->latest()
            ->get();

        return Inertia::render('Admin/Advertisements/Index', [
            'ads' => $ads
        ]);
    }
        */

    public function index(Request $request)
    {
        $ads = Advertisement::with(['categories', 'subCategories'])
            ->when($request->search, function ($query) use ($request) {
                $query->where('ad_name', 'like', '%'.$request->search.'%');
            })
            ->when($request->category, function ($query) use ($request) {
                $query->whereHas('categories', function ($q) use ($request) {
                    $q->where('categories.id', $request->category);
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::select('id', 'name')->get();

        return Inertia::render('Admin/Advertisements/Index', [
            'ads' => $ads,
            'categories' => $categories,
            'filters' => $request->only(['search', 'category']),
            'placementChoices' => AdvertisementPlacements::choices(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Advertisements/Create', [
            'categories' => Category::select('id', 'name')->get(),
            'subCategories' => SubCategory::select('id', 'name', 'category_id')->get(),
            'placementChoices' => AdvertisementPlacements::choices(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'ad_name' => 'required|string|max:255',
            'ad_url' => 'nullable|url',
            'ad_image' => 'nullable|image|max:2048',
            'ad_code' => 'nullable|string',
            'is_global' => 'boolean',
            'status' => 'boolean',

            'categories' => 'nullable|array',
            'categories.*' => 'exists:categories,id',

            'sub_categories' => 'nullable|array',
            'sub_categories.*' => 'exists:sub_categories,id',
        ]);

        $this->validatePlacement($request);

        $imagePath = null;

        if ($request->hasFile('ad_image')) {
            $imagePath = $request->file('ad_image')->store('ads', 'public');
        }

        $ad = Advertisement::create([
            'ad_name' => $request->ad_name,
            'ad_url' => $request->ad_url,
            'ad_image' => $imagePath,
            'ad_code' => $request->ad_code,
            'is_global' => $request->is_global ?? false,
            'status' => $request->status ?? true,
        ]);

        $ad->categories()->sync($request->categories ?? []);
        $ad->subCategories()->sync($request->sub_categories ?? []);

        return redirect()->route('admin.advertisements.index')->with('success', 'Advertisement created successfully');

    }

    public function edit(Advertisement $advertisement)
    {
        $advertisement->load(['categories', 'subCategories']);

        return Inertia::render('Admin/Advertisements/Edit', [
            'ad' => $advertisement,
            'categories' => Category::select('id', 'name')->get(),
            'subCategories' => SubCategory::select('id', 'name', 'category_id')->get(),
            'placementChoices' => AdvertisementPlacements::choices(),
        ]);
    }

    public function update(Request $request, Advertisement $advertisement)
    {
        $request->validate([
            'ad_name' => 'required|string|max:255',
            'ad_url' => 'nullable|url',
            'ad_image' => 'nullable|image|max:2048',
            'ad_code' => 'nullable|string',
            'is_global' => 'boolean',
            'status' => 'boolean',

            'categories' => 'nullable|array',
            'categories.*' => 'exists:categories,id',

            'sub_categories' => 'nullable|array',
            'sub_categories.*' => 'exists:sub_categories,id',
        ]);

        $this->validatePlacement($request, (string) $advertisement->ad_name);

        $imagePath = $advertisement->ad_image;

        if ($request->hasFile('ad_image')) {

            // delete old image
            if ($advertisement->ad_image && Storage::disk('public')->exists($advertisement->ad_image)) {
                Storage::disk('public')->delete($advertisement->ad_image);
            }

            $imagePath = $request->file('ad_image')->store('ads', 'public');
        }

        $advertisement->update([
            'ad_name' => $request->ad_name,
            'ad_url' => $request->ad_url,
            'ad_image' => $imagePath,
            'ad_code' => $request->ad_code,
            'is_global' => $request->is_global ?? false,
            'status' => $request->status ?? true,
        ]);

        $advertisement->categories()->sync($request->categories ?? []);
        $advertisement->subCategories()->sync($request->sub_categories ?? []);

        return redirect()
            ->route('admin.advertisements.index')
            ->with('success', 'Advertisement updated successfully');
    }

    private function validatePlacement(Request $request, ?string $previous = null): void
    {
        $name = $request->string('ad_name')->toString();
        if (! AdvertisementPlacements::accepts($name, $previous)) {
            throw ValidationException::withMessages(['ad_name' => 'Select an available Magazine placement using its exact key.']);
        }
        if (AdvertisementPlacements::isReserved($name) && (! $request->boolean('is_global') || ! empty($request->input('categories')) || ! empty($request->input('sub_categories')))) {
            throw ValidationException::withMessages(['ad_name' => 'Magazine placements require Global Ad and no category or subcategory assignments.']);
        }
    }

    public function toggleStatus(Advertisement $advertisement)
    {
        $advertisement->update([
            'status' => ! $advertisement->status,
        ]);

        return back()->with('success', 'Advertisement status updated');
    }

    public function destroy(Advertisement $advertisement)
    {
        // delete image if exists
        if ($advertisement->ad_image && Storage::disk('public')->exists($advertisement->ad_image)) {
            Storage::disk('public')->delete($advertisement->ad_image);
        }

        $advertisement->delete();

        return back()->with('success', 'Advertisement deleted');
    }
}
