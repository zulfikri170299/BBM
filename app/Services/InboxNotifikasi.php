<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

class InboxNotifikasi
{
    private const MAX_UNREAD = 50;

    private const MAX_VISIBLE = 10;

    private const LIFETIME = 7 * 86400;

    public function push(User $user, string $id, array $data): void
    {
        $this->update($user, fn (array $items) => [
            $id => [
                'id' => $id,
                'title' => $data['title'],
                'message' => $data['message'],
                'created_at' => now()->timestamp,
            ],
        ] + $items);
    }

    public function snapshot(User $user): array
    {
        $cached = $this->active($this->key($user));

        // Existing notifications remain visible until read.
        $legacy = $user->unreadNotifications();
        $legacyCount = $legacy->count();
        $legacyItems = $legacyCount > 0
            ? $legacy->latest()->limit(self::MAX_VISIBLE)->get()->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->data['title'],
                'message' => $item->data['message'],
                'created_at' => $item->created_at->timestamp,
            ])
            : [];

        return [
            'count' => count($cached) + $legacyCount,
            'items' => collect($cached)->concat($legacyItems)
                ->sortByDesc('created_at')->take(self::MAX_VISIBLE)->values()
                ->map(fn (array $item) => [
                    'id' => $item['id'],
                    'title' => $item['title'],
                    'message' => $item['message'],
                    'time' => CarbonImmutable::createFromTimestamp($item['created_at'], config('app.timezone'))->diffForHumans(),
                    'read_url' => route('notifications.read', ['id' => $item['id']]),
                ])->all(),
        ];
    }

    public function markAsRead(User $user, string $id): array
    {
        $this->update($user, fn (array $items) => array_diff_key($items, [$id => true]));
        $user->unreadNotifications()->whereKey($id)->update(['read_at' => now()]);

        return $this->snapshot($user);
    }

    public function markAllAsRead(User $user): array
    {
        $this->update($user, fn () => []);
        $user->unreadNotifications()->update(['read_at' => now()]);

        return $this->snapshot($user);
    }

    private function update(User $user, callable $change): void
    {
        $key = $this->key($user);
        $cache = Cache::store('file');

        $cache->lock($key.':lock', 10)->block(5, function () use ($cache, $key, $change) {
            $items = array_slice($change($this->active($key)), 0, self::MAX_UNREAD, true);
            if ($items === []) {
                $cache->forget($key);

                return;
            }

            $cache->put($key, $items, self::LIFETIME);
        });
    }

    private function active(string $key): array
    {
        $cutoff = now()->timestamp - self::LIFETIME;

        return array_filter(
            Cache::store('file')->get($key, []),
            fn (array $item) => $item['created_at'] > $cutoff,
        );
    }

    private function key(User $user): string
    {
        return 'inbox-notifikasi:'.$user->getKey();
    }
}
