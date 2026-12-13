<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Domain\Homepage\HomepageSectionTypeRegistry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReorderHomepageSectionsRequest;
use App\Http\Requests\Admin\SaveHomepageSectionRequest;
use App\Http\Requests\Admin\UpdateHomepageSectionStatusRequest;
use App\Models\Category;
use App\Models\HomepageLayout;
use App\Models\HomeSection;
use App\Models\VideoCategory;
use App\Services\Frontend\HomepageSectionOrdering;
use App\Services\Frontend\HomepageSectionRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class HomeSectionController extends Controller
{
    public function __construct(private HomepageSectionRepository $sections) {}

    public function index(Request $request)
    {
        $key = $request->query()['layout'] ?? HomepageLayoutKey::ClassicNews->value;
        abort_unless(is_string($key), 404);
        $layout = HomepageLayoutKey::tryFrom($key);
        abort_if($layout === null, 404);
        $sections = $this->sections->forAdmin($layout)->with([
            'category',
            'videoCategory',
        ])
            ->get();

        $categories = Category::where('status', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $videoCategories = VideoCategory::where('status', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Admin/HomepageBuilder', [

            'sections' => $sections,
            'builderLayout' => $layout->value,
            'sectionChoices' => HomepageSectionTypeRegistry::choices($layout),
            'builderWritable' => $layout === HomepageLayoutKey::ClassicNews,

            'categories' => $categories,

            'videoCategories' => $videoCategories,

        ]);
    }

    public function store(SaveHomepageSectionRequest $request)
    {
        DB::transaction(function () use ($request) {
            $owner = $this->lockClassic();
            $this->validateSectionType($request);
            $section = new HomeSection($this->attributes($request));
            $section->homepageLayout()->associate($owner);
            $section->fill([
                'order' => ((int) $this->sections->forAdmin(HomepageLayoutKey::ClassicNews)->reorder()->max('order')) + 1,
                'status' => true,
            ]);
            $section->save();
        });

        return back()->with('success', 'Section created successfully.');
    }

    public function update(SaveHomepageSectionRequest $request, HomeSection $homepage_builder)
    {
        DB::transaction(function () use ($request, $homepage_builder) {
            $this->lockClassic();
            $section = $this->sections->forAdmin(HomepageLayoutKey::ClassicNews)->lockForUpdate()->findOrFail($homepage_builder->getKey());
            $this->validateSectionType($request, $section);
            $section->update($this->attributes($request));
        });

        return back()->with('success', 'Section updated successfully.');
    }

    public function destroy(HomeSection $homepage_builder)
    {
        DB::transaction(function () use ($homepage_builder) {
            $this->lockClassic();
            $this->sections->forAdmin(HomepageLayoutKey::ClassicNews)->lockForUpdate()->findOrFail($homepage_builder->getKey())->delete();
            foreach ($this->sections->forAdmin(HomepageLayoutKey::ClassicNews)->lockForUpdate()->get() as $index => $section) {
                $section->update(['order' => $index + 1]);
            }
        });

        return back()->with('success', 'Section deleted successfully.');
    }

    public function updateOrder(ReorderHomepageSectionsRequest $request, HomepageSectionOrdering $ordering)
    {
        $ordering->reorder(HomepageLayoutKey::ClassicNews, $request->validated('order'));

        return back()->with('success', 'Homepage sections order updated successfully.');
    }

    public function updateStatus(UpdateHomepageSectionStatusRequest $request, HomepageSectionOrdering $ordering, $id)
    {
        abort_unless(filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false, 404);
        $ordering->setStatus(HomepageLayoutKey::ClassicNews, (int) $id, $request->boolean('status'));

        return back()->with('success', 'Section status updated successfully.');
    }

    private function lockClassic(): HomepageLayout
    {
        return HomepageLayout::query()->where('key', HomepageLayoutKey::ClassicNews->value)->lockForUpdate()->firstOrFail();
    }

    private function validateSectionType(SaveHomepageSectionRequest $request, ?HomeSection $existing = null): void
    {
        $type = $request->string('type')->toString();
        $content = $request->string('content_type')->toString();
        if (HomepageSectionTypeRegistry::supports(HomepageLayoutKey::ClassicNews, $type, $content)) {
            return;
        }
        if ($existing !== null && $existing->type === $type && ($existing->content_type ?? 'news') === $content) {
            return;
        }

        throw ValidationException::withMessages(['type' => 'Unsupported section type for this content type.']);
    }

    private function attributes(SaveHomepageSectionRequest $request): array
    {
        $data = $request->validated();
        $slug = $data['content_type'] === 'news' ? ($data['category_slug'] ?? null) : null;

        return [
            'content_type' => $data['content_type'],
            'type' => $data['type'],
            'category_slug' => $slug,
            'category_id' => $slug === null ? null : Category::query()->where('slug', $slug)->firstOrFail()->getKey(),
            'video_category_id' => $data['content_type'] === 'video' ? ($data['video_category_id'] ?? null) : null,
            'limit' => $data['limit'],
            'advertisement_id' => $data['advertisement_id'] ?? null,
        ];
    }
}
