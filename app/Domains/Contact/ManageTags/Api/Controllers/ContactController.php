<?php

namespace App\Domains\Contact\ManageTags\Api\Controllers;

use App\Http\Controllers\ApiController;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{QueryParam, ResponseFromApiResource};

/**
 * @group Contact management
 *
 * @subgroup Contacts
 */
class ContactController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:read')->only(['index', 'show']);

        parent::__construct();
    }

    /**
     * List contacts with optional tag filtering (AND logic).
     */
    #[QueryParam('tags', description: 'Array of tag IDs. Returns contacts that have ALL specified tags.', required: false)]
    #[QueryParam('sort', description: 'Sort field: name, created_at, updated_at. Defaults to name.', required: false)]
    #[QueryParam('limit', description: 'Number of results per page (1-100).', required: false)]
    #[ResponseFromApiResource(ContactResource::class, Contact::class, collection: true)]
    public function index(Request $request)
    {
        $vaultIds = $request->user()->account->vaults()->pluck('id');
        $tagIds = array_filter((array) $request->input('tags', []), fn ($id) => $id !== null && $id !== '');

        $contacts = Contact::query()
            ->whereIn('vault_id', $vaultIds)
            ->where('listed', true);

        if ($tagIds !== []) {
            $contacts->whereIn('contacts.id', function ($query) use ($tagIds) {
                $query->select('taggable_id')
                    ->from('taggables')
                    ->where('taggable_type', Contact::class)
                    ->whereIn('tag_id', $tagIds)
                    ->groupBy('taggable_id')
                    ->havingRaw('COUNT(DISTINCT tag_id) = ?', [count($tagIds)]);
            });
        }

        $sort = $request->input('sort', 'name');
        $sortColumn = match ($sort) {
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            default => 'first_name',
        };

        $contacts = $contacts
            ->orderBy($sortColumn)
            ->paginate($this->getLimitPerPage());

        return ContactResource::collection($contacts);
    }

    /**
     * Retrieve a contact.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function show(Request $request, string $contactId)
    {
        $vaultIds = $request->user()->account->vaults()->pluck('id');

        $contact = Contact::query()
            ->whereIn('vault_id', $vaultIds)
            ->findOrFail($contactId);

        return new ContactResource($contact);
    }
}
