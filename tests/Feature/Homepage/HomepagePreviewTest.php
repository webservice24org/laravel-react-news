<?php

namespace Tests\Feature\Homepage;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HomepagePreviewTest extends TestCase
{
    public function test_guest_is_redirected(): void
    {
        $this->get('/admin/homepage-designs/classic-news/preview')->assertRedirect(route('login'));
    }

    public function test_non_admin_is_forbidden(): void
    {
        DB::beginTransaction();
        try {
            $this->actingAs(User::factory()->create())->get('/admin/homepage-designs/classic-news/preview')->assertForbidden();
        } finally {
            DB::rollBack();
        }
    }

    public function test_admin_preview_is_isolated(): void
    {
        DB::beginTransaction();
        try {
            $user = User::factory()->create();
            $user->assignRole(Role::findOrCreate('Admin', 'web'));
            $before = DB::table('homepage_settings')->get()->toJson();
            $response = $this->actingAs($user)->get('/admin/homepage-designs/classic-news/preview');
            $response->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')->assertSee('Administrator preview')->assertDontSee('<script', false);
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
            $this->assertStringContainsString("default-src 'none'", (string) $response->headers->get('Content-Security-Policy'));
            $this->get('/admin/homepage-designs/unknown/preview')->assertNotFound();
            $this->get('/admin/homepage-designs/magazine-edition/preview')->assertNotFound();
            $this->assertSame($before, DB::table('homepage_settings')->get()->toJson());
        } finally {
            DB::rollBack();
        }
    }
}
