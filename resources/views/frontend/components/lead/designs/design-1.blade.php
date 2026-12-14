<section class="max-w-7xl mx-auto py-2">
    <div class="container">
        <div class="grid grid-cols-12 gap-6">

            <div class="col-span-12 lg:col-span-8 space-y-2">

                @include('frontend.components.lead.main', [
                    'news' => $leadNews->first()
                ])

                @include('frontend.components.lead.grid', [
                    'news' => $leadNews->slice(1)
                ])

                <div class="mt-10">
                    @include('frontend.components.advertisement', [
                        'ad' => $ads['below_lead_news_grid']
                    ])
                </div>

            </div>

            <div class="col-span-12 lg:col-span-4">
                <div class="mb-5">
                    @include('frontend.components.monthly-edition-calendar')
                </div>
                @include('frontend.components.lead.sub-lead', [
                    'news' => $subLeadNews
                ])

                @if(($homepageSettings['show_advertisements'] ?? true))
                    <div class="mt-4">

                        @include('frontend.components.advertisement', [
                            'ad' => $ads['sidebar_top'] ?? null
                        ])

                    </div>
                @endif


            </div>

        </div>
    </div>
</section>