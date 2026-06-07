<?php

namespace App\Domains\Contact\ManageTags\Api\Controllers;

use App\Domains\Contact\ManageTags\Services\AttachTagsToContact;
use App\Domains\Contact\ManageTags\Services\DetachTagFromContact;
use App\Http\Controllers\ApiController;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{BodyParam, ResponseFromApiResource};

/**
 * @group Tag management
 *
 * @subgroup Contact tags
 */
class ContactTagController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:write');

        parent::__construct();
    }

    /**
     * Attach tags to a contact.
     */
    #[BodyParam('tag_ids', description: 'Array of tag IDs to attach.', required: true)]
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function store(Request $request, string $contactId)
    {
        $contact = $this->findContactForUser($request, $contactId);

        (new AttachTagsToContact)->execute([
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $contact->vault_id,
            'contact_id' => $contact->id,
            'tag_ids' => $request->input('tag_ids', []),
        ]);

        return new ContactResource($contact->refresh());
    }

    /**
     * Detach a tag from a contact.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function destroy(Request $request, string $contactId, int $tagId)
    {
        $contact = $this->findContactForUser($request, $contactId);

        (new DetachTagFromContact)->execute([
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $contact->vault_id,
            'contact_id' => $contact->id,
            'tag_id' => $tagId,
        ]);

        return new ContactResource($contact->refresh());
    }

    private function findContactForUser(Request $request, string $contactId): Contact
    {
        $vaultIds = $request->user()->account->vaults()->pluck('id');

        return Contact::query()
            ->whereIn('vault_id', $vaultIds)
            ->findOrFail($contactId);
    }
}
