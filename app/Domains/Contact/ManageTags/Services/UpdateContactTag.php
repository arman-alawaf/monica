<?php

namespace App\Domains\Contact\ManageTags\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Tag;
use App\Services\BaseService;
use App\Services\TagCacheService;
use Illuminate\Support\Str;

class UpdateContactTag extends BaseService implements ServiceInterface
{
    private Tag $tag;

    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'author_id' => 'required|uuid|exists:users,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'tag_id' => 'required|integer|exists:tags,id',
            'name' => 'required|string|max:255',
            'tag_category' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:255',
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

    public function execute(array $data): Tag
    {
        $this->validateRules($data);

        $this->tag = $this->vault->tags()->findOrFail($data['tag_id']);

        $this->tag->update([
            'name' => $data['name'],
            'slug' => Str::slug($data['name'], '-', language: currentLang()),
            'tag_category' => $data['tag_category'] ?? null,
            'color' => $data['color'] ?? null,
        ]);

        TagCacheService::forget($data['account_id']);

        return $this->tag->refresh();
    }
}
