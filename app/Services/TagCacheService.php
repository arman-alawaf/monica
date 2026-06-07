<?php

namespace App\Services;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

class TagCacheService
{
    public const TTL_SECONDS = 600;

    /**
     * Cache key format: tags:account:{account_id}:list
     */
    public static function listCacheKey(string $accountId): string
    {
        return "tags:account:{$accountId}:list";
    }

    public static function store(): Repository
    {
        return Cache::store(config('monica-tags.cache_store', 'redis'));
    }

    public static function remember(string $accountId, callable $callback): mixed
    {
        return self::store()->remember(
            self::listCacheKey($accountId),
            self::TTL_SECONDS,
            $callback
        );
    }

    public static function forget(string $accountId): void
    {
        self::store()->forget(self::listCacheKey($accountId));
    }
}
