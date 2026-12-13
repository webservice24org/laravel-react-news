<?php

namespace Tests\Feature\Magazine;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagazineCoverInterfaceTest extends TestCase
{
    private const BASE = '/admin/magazine-editions';

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Admin', 'web'));
        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_cover_upload_replacement_removal_and_stale_version(): void
    {
        Storage::fake('public');
        $id = $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2028, 'month' => 2])->assertCreated()->json('data.id');
        $url = self::BASE.'/'.$id;
        $first = $this->post($url.'/cover', ['version' => 1, 'cover_file' => UploadedFile::fake()->image('cover.png', 120, 160)], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.version', 2)->json('data.cover_image');
        $this->assertIsString($first);
        Storage::disk('public')->assertExists($first);
        $this->assertStringEndsWith('.webp', $first);
        $this->post($url.'/cover', ['version' => 1, 'cover_file' => UploadedFile::fake()->image('stale.png')], ['Accept' => 'application/json'])->assertConflict();
        $this->assertCount(1, Storage::disk('public')->allFiles('magazine-covers'));
        $second = $this->post($url.'/cover', ['version' => 2, 'cover_file' => UploadedFile::fake()->image('replacement.jpg')], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.version', 3)->json('data.cover_image');
        $this->assertIsString($second);
        $this->assertNotSame($first, $second);
        $this->patchJson($url, ['version' => 3, 'cover_image' => null])->assertOk()->assertJsonPath('data.cover_image', null)->assertJsonPath('data.version', 4);
        Storage::disk('public')->assertExists([$first, $second]);
        $this->assertSame(4, DB::table('magazine_edition_events')->count());
    }

    public function test_invalid_cover_does_not_write(): void
    {
        Storage::fake('public');
        $id = $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2028, 'month' => 2])->assertCreated()->json('data.id');
        $this->post(self::BASE.'/'.$id.'/cover', ['version' => 1, 'cover_file' => UploadedFile::fake()->create('unsafe.svg', 1, 'image/svg+xml')], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertSame([], Storage::disk('public')->allFiles('magazine-covers'));
        $this->assertSame(1, DB::table('magazine_edition_events')->count());
    }
}
