<?php

namespace App\Domains\Contact\ManageTags\Services;

use App\Interfaces\ServiceInterface;
use App\Services\BaseService;
use App\Services\TagCacheService;

class DetachTagFromContact extends BaseService implements ServiceInterface
{
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'author_id' => 'required|uuid|exists:users,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'contact_id' => 'required|uuid|exists:contacts,id',
            'tag_id' => 'required|integer|exists:tags,id',
        ];
    }

    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'author_must_be_vault_editor',
            'vault_must_belong_to_account',
            'contact_must_belong_to_vault',
        ];
    }

    public function execute(array $data): void
    {
        $this->validateRules($data);

        $this->contact->tags()->detach($data['tag_id']);

        TagCacheService::forget($data['account_id']);
    }
}
