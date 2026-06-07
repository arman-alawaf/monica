<?php

namespace App\Domains\Contact\ManageTags\Services;

use App\Interfaces\ServiceInterface;
use App\Services\BaseService;
use App\Services\TagCacheService;

class DestroyContactTag extends BaseService implements ServiceInterface
{
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'author_id' => 'required|uuid|exists:users,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'tag_id' => 'required|integer|exists:tags,id',
            'reassign_tag_id' => 'nullable|integer|exists:tags,id',
        ];
    }

    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'author_must_be_vault_editor',
            'vault_must_belong_to_account',
        ];
    }

    public function execute(array $data): void
    {
        $this->validateRules($data);

        $tag = $this->vault->tags()->findOrFail($data['tag_id']);

        if (! empty($data['reassign_tag_id'])) {
            $reassignTag = $this->vault->tags()->findOrFail($data['reassign_tag_id']);

            $contactIds = $tag->contacts()->pluck('contacts.id');

            if ($contactIds->isNotEmpty()) {
                $reassignTag->contacts()->syncWithoutDetaching($contactIds->all());
            }
        }

        $tag->contacts()->detach();
        $tag->delete();

        TagCacheService::forget($data['account_id']);
    }
}
