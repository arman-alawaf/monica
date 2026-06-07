<?php

namespace App\Domains\Contact\ManageTags\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Tag;
use App\Services\BaseService;
use App\Services\TagCacheService;
use Illuminate\Validation\ValidationException;

class AttachTagsToContact extends BaseService implements ServiceInterface
{
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'author_id' => 'required|uuid|exists:users,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'contact_id' => 'required|uuid|exists:contacts,id',
            'tag_ids' => 'required|array|min:1',
            'tag_ids.*' => 'integer|exists:tags,id',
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

        $tags = Tag::query()
            ->where('vault_id', $this->vault->id)
            ->whereIn('id', $data['tag_ids'])
            ->pluck('id');

        if ($tags->count() !== count($data['tag_ids'])) {
            throw ValidationException::withMessages([
                'tag_ids' => 'One or more tags do not belong to this vault.',
            ]);
        }

        $this->contact->tags()->syncWithoutDetaching($data['tag_ids']);

        TagCacheService::forget($data['account_id']);
    }
}
