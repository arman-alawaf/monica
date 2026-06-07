<?php

namespace App\Domains\Contact\ManageTags\Api\Controllers;

use App\Domains\Contact\ManageTags\Services\CreateContactTag;
use App\Domains\Contact\ManageTags\Services\DestroyContactTag;
use App\Domains\Contact\ManageTags\Services\UpdateContactTag;
use App\Http\Controllers\ApiController;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use App\Services\TagCacheService;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{BodyParam, ResponseFromApiResource};

/**
 * @group Tag management
 *
 * @subgroup Tags
 */
class TagController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:read')->only(['index', 'show']);
        $this->middleware('abilities:write')->only(['store', 'update', 'destroy']);

        parent::__construct();
    }

    /**
     * List all tags for the authenticated user's account with usage counts.
     */
    #[ResponseFromApiResource(TagResource::class, Tag::class, collection: true)]
    public function index(Request $request)
    {
        $accountId = $request->user()->account_id;
        $vaultIds = $request->user()->account->vaults()->pluck('id');

        $tags = TagCacheService::remember($accountId, function () use ($vaultIds) {
            return Tag::query()
                ->whereIn('vault_id', $vaultIds)
                ->withCount('contacts as usage_count')
                ->orderBy('name')
                ->get();
        });

        return TagResource::collection($tags);
    }

    /**
     * Create a new tag.
     */
    #[BodyParam('name', description: 'The name of the tag. Max 255 characters.')]
    #[BodyParam('vault_id', description: 'The vault the tag belongs to. Defaults to the first vault in the account.', required: false)]
    #[BodyParam('tag_category', description: 'Optional category to group tags.', required: false)]
    #[BodyParam('color', description: 'Optional color for the tag.', required: false)]
    #[ResponseFromApiResource(TagResource::class, Tag::class, status: 201)]
    public function store(Request $request)
    {
        $vaultId = $request->input('vault_id')
            ?? $request->user()->account->vaults()->value('id');

        $tag = (new CreateContactTag)->execute([
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'name' => $request->input('name'),
            'tag_category' => $request->input('tag_category'),
            'color' => $request->input('color'),
        ]);

        $tag->usage_count = 0;

        return (new TagResource($tag))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Retrieve a tag.
     */
    #[ResponseFromApiResource(TagResource::class, Tag::class)]
    public function show(Request $request, int $tagId)
    {
        $vaultIds = $request->user()->account->vaults()->pluck('id');

        $tag = Tag::query()
            ->whereIn('vault_id', $vaultIds)
            ->withCount('contacts as usage_count')
            ->findOrFail($tagId);

        return new TagResource($tag);
    }

    /**
     * Update a tag.
     */
    #[BodyParam('name', description: 'The name of the tag. Max 255 characters.')]
    #[BodyParam('tag_category', description: 'Optional category to group tags.', required: false)]
    #[BodyParam('color', description: 'Optional color for the tag.', required: false)]
    #[ResponseFromApiResource(TagResource::class, Tag::class)]
    public function update(Request $request, int $tagId)
    {
        $vaultIds = $request->user()->account->vaults()->pluck('id');
        $tag = Tag::query()->whereIn('vault_id', $vaultIds)->findOrFail($tagId);

        $tag = (new UpdateContactTag)->execute([
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $tag->vault_id,
            'tag_id' => $tagId,
            'name' => $request->input('name', $tag->name),
            'tag_category' => $request->input('tag_category', $tag->tag_category),
            'color' => $request->input('color', $tag->color),
        ]);

        $tag->usage_count = $tag->contacts()->count();

        return new TagResource($tag);
    }

    /**
     * Delete a tag.
     *
     * Removes the tag from all contacts. Optionally reassigns contacts to another tag.
     */
    #[BodyParam('reassign_tag_id', description: 'Optional tag ID to reassign contacts to before deletion.', required: false)]
    public function destroy(Request $request, int $tagId)
    {
        $vaultIds = $request->user()->account->vaults()->pluck('id');
        $tag = Tag::query()->whereIn('vault_id', $vaultIds)->findOrFail($tagId);

        (new DestroyContactTag)->execute([
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $tag->vault_id,
            'tag_id' => $tagId,
            'reassign_tag_id' => $request->input('reassign_tag_id'),
        ]);

        return $this->respondObjectDeleted((string) $tagId);
    }
}
