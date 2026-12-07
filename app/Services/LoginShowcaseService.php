<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ContentPostRepository;

/**
 * The slides beside the Log in form: the campus photo with the caption from Settings first, then AGILE's next events
 * and latest news or announcements, so the page changes whenever the MSW Committee publishes. Public posts only.
 */
final class LoginShowcaseService
{
    private const EVENTS = 3;
    private const NEWS = 2;

    public function __construct(private readonly ContentPostRepository $posts = new ContentPostRepository())
    {
    }

    /**
     * @return list<array{photo: string, kicker: string, title: string, text: string, url: ?string}>
     */
    public function slides(): array
    {
        $side = SettingsService::loginSide();
        $slides = [['photo' => $side['photo'], 'kicker' => '', 'title' => $side['title'], 'text' => $side['text'], 'url' => null]];

        foreach ($this->posts->publishedList('event', '', 1, self::EVENTS, 'upcoming')['data'] as $event) {
            $slides[] = [
                'photo' => $this->photo($event, $side['photo']),
                'kicker' => 'Upcoming event · ' . date('D, M j', (int) strtotime((string) $event['event_start'])),
                'title' => (string) $event['title'],
                'text' => (string) $event['excerpt'],
                'url' => route('posts.show', ['slug' => $event['slug']]),
            ];
        }

        $latest = [
            ...$this->posts->publishedList('news', '', 1, self::NEWS)['data'],
            ...$this->posts->publishedList('announcement', '', 1, self::NEWS)['data'],
        ];
        // Newest first, the later post first when two share a time, as the News page orders them.
        usort($latest, static fn (array $a, array $b): int => [(string) $b['published_at'], (int) $b['post_id']] <=> [(string) $a['published_at'], (int) $a['post_id']]);

        foreach (array_slice($latest, 0, self::NEWS) as $post) {
            $slides[] = [
                'photo' => $this->photo($post, $side['photo']),
                'kicker' => ($post['type'] === 'news' ? 'News' : 'Announcement') . ' · ' . date('M j', (int) strtotime((string) $post['published_at'])),
                'title' => (string) $post['title'],
                'text' => (string) $post['excerpt'],
                'url' => route('posts.show', ['slug' => $post['slug']]),
            ];
        }

        return $slides;
    }

    /**
     * The post's cover photo, or the campus photo when the post has none or its file is gone, so a slide never shows
     * a broken image.
     *
     * @param array<string, mixed> $post
     */
    private function photo(array $post, string $fallback): string
    {
        $stored = (string) ($post['cover_image'] ?? '');

        try {
            return $stored !== '' && is_file((new FileStorageService())->path($stored)) ? media_url($stored) : $fallback;
        } catch (\InvalidArgumentException) {
            return $fallback;
        }
    }
}
