@php
    $leadDesignView = app(
        \App\Services\Frontend\LeadDesignResolver::class
    )->view();
@endphp

@include($leadDesignView, [
    'leadNews' => $leadNews,
    'subLeadNews' => $subLeadNews,
    'ads' => $ads ?? [],
])