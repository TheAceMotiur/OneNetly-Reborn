<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\TwitterPost;
use App\Models\User;

class TwitterPublisher
{
    public function __construct(private TwitterClient $client) {}

    /**
     * Publish one stored post and record the result.
     */
    public function publish(TwitterPost $post): bool
    {
        if ($post->status === 'published') {
            return true;
        }

        $profile = $post->profile;

        if (! $profile instanceof Profile) {
            $post->update([
                'status' => 'failed',
                'error' => __('The page for this post no longer exists.'),
            ]);

            return false;
        }

        $account = $profile->user;
        $meter = app(UsageMeter::class);

        if ($account instanceof User && ! $meter->allows($account, 'twitter_post')) {
            $post->update([
                'status' => 'failed',
                'error' => __('Monthly X post limit reached. Upgrade your plan to keep posting.'),
            ]);

            return false;
        }

        $result = $this->client->createTweet($profile, $post->body);

        if ($result['ok']) {
            if ($account instanceof User) {
                $cost = str_contains($post->body, 'http')
                    ? (int) config('usage.metrics.twitter_post.link_cost_micros', 200000)
                    : $meter->unitCost('twitter_post');

                $meter->record($account, 'twitter_post', 1, $cost);
            }

            $post->update([
                'status' => 'published',
                'published_at' => now(),
                'external_id' => $result['id'],
                'error' => null,
                'meta' => $result['data'],
            ]);

            return true;
        }

        $post->update([
            'status' => 'failed',
            'error' => $result['error'],
            'meta' => $result['data'],
        ]);

        return false;
    }
}
