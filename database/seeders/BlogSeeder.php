<?php

namespace Database\Seeders;

use App\Models\{Post, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Two sample blog posts, added to whatever is already there (nothing is erased):
 *   php artisan db:seed --class=BlogSeeder
 * Running it again does not add them twice. It refuses to run on the live shop.
 */
class BlogSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipped: this is the live shop.');

            return;
        }
        File::ensureDirectoryExists(public_path('uploads/blog'));
        $writer = User::where('role', 'editor')->value('id') ?? User::where('role', 'admin')->value('id');
        foreach ([
            ['How a basket tote is made', 'bags.jpg', 2, 'From a sisal panel to a finished bag, in four steps.',
                '<p>Every basket tote starts as a woven sisal panel and passes through four pairs of hands.</p><h2>1. Cutting</h2><p>The leather is marked with a pattern and cut by hand, so very little is wasted.</p><h2>2. Making</h2><p>Handles and trim are stitched on, then the lining goes in.</p><blockquote>A straight seam is patience you can see.</blockquote><h2>3. Finishing</h2><ul><li>Edges are smoothed and waxed</li><li>The cord is threaded</li><li>Loose ends are trimmed</li></ul><h2>4. Quality check</h2><p>Each bag is filled, lifted and looked over before it reaches the shop.</p><p><em>This is a sample post. Edit it or remove it under Blog.</em></p>'],
            ['Caring for your leather', 'hand.jpg', 9, 'Three small habits that keep a bag good for years.',
                '<p>Good leather gets better with age, as long as it is looked after. These three habits take a few minutes.</p><h2>Wipe it dry</h2><p>Use a soft, dry cloth after rain or dust. Let a wet bag dry in the shade, never next to a fire or heater.</p><h2>Keep it out of strong sun</h2><p>Long hours in the sun fade the colour and make leather stiff. Hang it indoors when you are not using it.</p><h2>Feed it twice a year</h2><p>Rub in a little leather cream, leave it for ten minutes, then wipe off what is left. Try a hidden spot first.</p><p><em>This is a sample post. Edit it or remove it under Blog.</em></p>'],
        ] as [$title, $picture, $days, $intro, $body]) {
            if (Post::where('title', $title)->exists()) {
                continue;
            }
            $slug = Post::uniqueSlug($title);
            File::copy(public_path("images/{$picture}"), public_path($photo = "uploads/blog/sample-{$slug}.jpg"));
            (new Post(['title' => $title, 'intro' => $intro, 'body' => $body, 'photo' => $photo, 'live' => true, 'goes_live_at' => now()->subDays($days), 'user_id' => $writer]))->forceFill(['slug' => $slug])->save();
            $this->command?->info("Added: {$title}");
        }
    }
}
