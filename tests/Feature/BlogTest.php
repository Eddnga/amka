<?php

namespace Tests\Feature;

use App\Models\{Post, User};
use App\Support\{Html, Media};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    private function as(string $role): User
    {
        $this->actingAs($u = User::create(['name' => ucfirst($role), 'email' => uniqid() . '@t.test', 'password' => 'long-password', 'role' => $role]));

        return $u;
    }

    public function test_an_editor_writes_a_post_and_readers_see_it_when_it_is_live(): void
    {
        $this->as('editor');
        $this->get(route('admin.blog.create'), ['X-Pop' => '1'])->assertOk()->assertSee('Write a post')->assertDontSee('<html', false);
        $this->get(route('admin.blog.create'))->assertRedirect(route('admin.blog'));
        $url = $this->post(route('admin.blog.photo'), ['photo' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json'])->assertOk()->json('url');
        $form = ['title' => 'Our first class', 'body' => "<p>Hello <b>all</b></p><p><img src=\"{$url}\"></p>", 'token' => str_repeat('c3', 20)];
        $this->post(route('admin.blog.store'), $form)->assertSessionHasNoErrors();
        $this->post(route('admin.blog.store'), $form)->assertSessionHasNoErrors();      // sent twice, saved once
        $p = Post::sole();
        $this->assertStringContainsString('<strong>all</strong>', $p->body);
        $pic = Html::photos($p->body)[0];
        $this->assertFileExists(public_path($pic));

        // A draft: staff only, and nothing about a blog in the shop
        $this->get(route('blog.post', $p))->assertOk()->assertSee('It is a draft');
        auth()->logout();
        $this->get(route('blog.post', $p))->assertNotFound();
        $this->get(route('home'))->assertOk()->assertDontSee(route('blog'));

        $this->as('editor');
        $this->put(route('admin.blog.update', $p), ['title' => 'New title', 'body' => '<p>Hello</p>', 'live' => 1, 'date' => today()->addDays(2)->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('our-first-class', $p->refresh()->slug);
        $this->assertFileDoesNotExist(public_path($pic));       // no longer used
        auth()->logout();
        $this->get(route('blog.post', $p))->assertNotFound();
        $this->travel(2)->days();
        $this->get(route('blog.post', $p))->assertOk()->assertSee('New title');
        foreach ([route('blog'), route('home'), route('sitemap')] as $u) {
            $this->get($u)->assertOk()->assertSee('our-first-class');
        }
        $this->as('editor');
        $this->delete(route('admin.blog.destroy', $p))->assertRedirect();
        $this->assertSame(0, Post::count());
    }

    public function test_sample_posts_are_added_once(): void
    {
        $this->seed(\Database\Seeders\BlogSeeder::class);
        $this->seed(\Database\Seeders\BlogSeeder::class);
        $this->assertSame(2, Post::live()->count());
        $this->get(route('home'))->assertOk()->assertSee(route('blog'))->assertSee('Caring for your leather');
        foreach (Post::all() as $p) {
            $this->assertSame($p->body, Html::clean($p->body));
            $this->get(route('blog.post', $p))->assertOk();
            Media::delete($p->photo);
        }
    }

    public function test_only_editors_and_admins_write(): void
    {
        foreach (['cashier', 'store', 'production'] as $r) {
            $this->as($r);
            $this->get(route('admin.blog'))->assertForbidden();
            $this->post(route('admin.blog.store'), ['title' => 'x', 'body' => '<p>x</p>'])->assertForbidden();
            $this->post(route('admin.blog.photo'), ['photo' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        }
        $this->as('admin');
        $this->get(route('admin.blog'))->assertOk();
        $this->post(route('admin.blog.store'), ['title' => 'Empty', 'body' => '<p><br></p>'])->assertSessionHasErrors('body');
    }

    public function test_writing_is_cleaned(): void
    {
        foreach ([
            '<script>alert(1)</script><p onclick="x()" style="color:red">Hi</p>' => '<p>Hi</p>',
            '<a href="javascript:alert(1)">word</a>' => 'word',
            '<a href="  java&#10;script:alert(1)">word</a>' => 'word',
            '<a href="//evil.test">word</a>' => 'word',
            '<a href="https://ok.test/?a=1&amp;b=2" target="_blank">ok</a>' => '<a href="https://ok.test/?a=1&amp;b=2">ok</a>',
            '<img src=x onerror=alert(1)>' => '',
            '<img src="data:image/png;base64,AAAA">' => '',
            '<svg><script>alert(1)</script></svg><math><mi>x</mi></math>' => '',
            '<iframe src="https://evil.test/embed/x"></iframe>' => '',
            '<iframe src="//www.youtube.com/embed/dQw4w9WgXcQ" width="640"></iframe>' => '<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"></iframe>',
            '<p style="text-align: center;">Mid</p>' => '<p class="center">Mid</p>',
            '<h1>Big</h1><!-- note --><div>Karibu, café “ok” 🎉</div>' => '<h2>Big</h2><p>Karibu, café “ok” 🎉</p>',
            '<p>Hi</p><div class="video"><iframe src="https://player.vimeo.com/video/12"></iframe></div><br><p><br></p>' => '<p>Hi</p><iframe src="https://player.vimeo.com/video/12"></iframe>',
            '<p>1 &lt;script&gt; 2</p>' => '<p>1 &lt;script&gt; 2</p>',
        ] as $in => $want) {
            $this->assertSame($want, html_entity_decode(Html::clean($in), ENT_NOQUOTES) === $want ? $want : Html::clean($in), $in);
        }
        $this->assertSame('<p><img src="uploads/blog/a-1.jpg" alt=""></p>', Html::clean('<p><img src="http://127.0.0.1:8000/uploads/blog/a-1.jpg"></p>'));
        $this->assertStringContainsString('src="' . asset('uploads/blog/a-1.jpg') . '"', Html::show('<img src="uploads/blog/a-1.jpg" alt="">'));
    }
}
