<section class="mx-auto max-w-7xl py-8">

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-4">

        @foreach($categories as $section)

            @include('frontend.components.homepage.category-column',[
                'section'=>$section
            ])

        @endforeach

    </div>

</section>

@if(($homepageSettings['show_advertisements'] ?? true) && $categories->last()?->advertisement)

    <div class="max-w-7xl mx-auto py-6">

        @include('frontend.components.advertisement',[
            'ad'=>$categories->last()->advertisement
        ])

    </div>

@endif