<?php

namespace Plugins\Blog\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Plugins\Blog\Models\Post;

class PublishScheduledPosts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'blog:publish-scheduled-posts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Publish posts that are scheduled for now or in the past';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();

        $posts = Post::where('status', 'scheduled')
            ->where('schedule_post', '<=', $now)
            ->get();

        $count = $posts->count();

        if ($count === 0) {
            $this->info('No scheduled posts to publish.');

            return;
        }

        foreach ($posts as $post) {
            $post->update([
                'status' => 'published',
                'published_at' => $now,
                'schedule_post' => null,
            ]);

            $this->info("Published post: {$post->title} (ID: {$post->id})");
        }

        $this->info("Successfully published {$count} posts.");
    }
}
