<?php

namespace Tests\Feature\Domains\Contact\ManageTags;

use App\Models\Contact;
use App\Models\Tag;
use App\Services\TagCacheService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\ApiTestCase;

class TagApiTest extends ApiTestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_creates_a_tag_and_lists_it(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));
        $user = $this->createUser(['read', 'write']);
        $vault = $this->createVaultUser($user, \App\Models\Vault::PERMISSION_EDIT);

        $response = $this->postJson('/api/tags', [
            'name' => 'colleague',
            'vault_id' => $vault->id,
            'tag_category' => 'Work',
            'color' => '#ff0000',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.name', 'colleague');
        $response->assertJsonPath('data.tag_category', 'Work');
        $response->assertJsonPath('data.color', '#ff0000');
        $response->assertJsonPath('data.usage_count', 0);

        $listResponse = $this->getJson('/api/tags');

        $listResponse->assertStatus(200);
        $listResponse->assertJsonCount(1, 'data');
        $listResponse->assertJsonPath('data.0.name', 'colleague');
        $listResponse->assertJsonPath('data.0.usage_count', 0);
    }

    /** @test */
    public function it_attaches_two_tags_to_a_contact_and_filters_by_both_tags(): void
    {
        $user = $this->createUser(['read', 'write']);
        $vault = $this->createVaultUser($user, \App\Models\Vault::PERMISSION_EDIT);

        $contactA = Contact::factory()->create(['vault_id' => $vault->id, 'listed' => true]);
        $contactB = Contact::factory()->create(['vault_id' => $vault->id, 'listed' => true]);

        $tagOne = Tag::factory()->create(['vault_id' => $vault->id, 'name' => 'family']);
        $tagTwo = Tag::factory()->create(['vault_id' => $vault->id, 'name' => 'client']);

        $this->postJson("/api/contacts/{$contactA->id}/tags", [
            'tag_ids' => [$tagOne->id, $tagTwo->id],
        ])->assertStatus(200);

        $this->postJson("/api/contacts/{$contactB->id}/tags", [
            'tag_ids' => [$tagOne->id],
        ])->assertStatus(200);

        $response = $this->getJson('/api/contacts?tags[]='.$tagOne->id.'&tags[]='.$tagTwo->id);

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $contactA->id);
    }

    /** @test */
    public function it_detaches_contacts_when_deleting_a_tag(): void
    {
        $user = $this->createUser(['read', 'write']);
        $vault = $this->createVaultUser($user, \App\Models\Vault::PERMISSION_EDIT);

        $contact = Contact::factory()->create(['vault_id' => $vault->id, 'listed' => true]);
        $tag = Tag::factory()->create(['vault_id' => $vault->id, 'name' => 'temporary']);

        $contact->tags()->attach($tag->id);

        $this->assertDatabaseHas('taggables', [
            'tag_id' => $tag->id,
            'taggable_id' => $contact->id,
            'taggable_type' => Contact::class,
        ]);

        $this->deleteJson('/api/tags/'.$tag->id)->assertStatus(200);

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
        $this->assertDatabaseMissing('taggables', [
            'tag_id' => $tag->id,
            'taggable_id' => $contact->id,
        ]);
    }

    /** @test */
    public function it_invalidates_tag_list_cache_on_tag_creation(): void
    {
        config(['monica-tags.cache_store' => 'array']);

        $user = $this->createUser(['read', 'write']);
        $vault = $this->createVaultUser($user, \App\Models\Vault::PERMISSION_EDIT);

        TagCacheService::remember($user->account_id, fn () => collect([
            ['id' => 999, 'name' => 'stale'],
        ]));

        $this->assertTrue(
            TagCacheService::store()->has(TagCacheService::listCacheKey($user->account_id))
        );

        $this->postJson('/api/tags', [
            'name' => 'fresh-tag',
            'vault_id' => $vault->id,
        ])->assertStatus(201);

        $this->assertFalse(
            TagCacheService::store()->has(TagCacheService::listCacheKey($user->account_id))
        );
    }
}
