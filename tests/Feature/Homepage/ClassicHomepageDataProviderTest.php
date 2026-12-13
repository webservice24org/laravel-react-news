<?php

namespace Tests\Feature\Homepage;

use App\Services\Frontend\ClassicHomepageDataProvider;
use App\Services\News\NewsService;
use Mockery;
use Tests\TestCase;

class ClassicHomepageDataProviderTest extends TestCase
{
    public function test_provider_preserves_exact_content_contract(): void
    {
        $news = Mockery::mock(NewsService::class);
        $ticker = collect(['ticker']);
        $lead = collect(['lead']);
        $subLead = collect(['sub-lead']);
        $sections = collect(['sections']);
        $news->shouldReceive('getLatestTickerNews')->once()->with(10)->andReturn($ticker);
        $news->shouldReceive('getLeadNews')->once()->withNoArgs()->andReturn($lead);
        $news->shouldReceive('getSubLeadNews')->once()->withNoArgs()->andReturn($subLead);
        $news->shouldReceive('homepageSections')->once()->withNoArgs()->andReturn($sections);

        $this->assertSame([
            'latestTickerNews' => $ticker,
            'leadNews' => $lead,
            'subLeadNews' => $subLead,
            'sections' => $sections,
        ], (new ClassicHomepageDataProvider($news))->data());
    }
}
