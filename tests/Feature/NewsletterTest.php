<?php

namespace Tests\Feature;

use App\Mail\NewsletterMail;
use App\Models\{Newsletter, Post, Subscriber, User};
use App\Support\{Content, Html};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Mail};
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    private function as(string $role): void
    {
        $this->actingAs(User::create(['name' => $role, 'email' => $role . uniqid() . '@t.test', 'password' => 'long-password', 'role' => $role]));
    }

    private function letter(): Newsletter { return Newsletter::create(['subject' => 'New bags', 'body' => '<p>Hello <strong>you</strong></p>']); }

    public function test_people_subscribe_and_leave_from_the_shop(): void
    {
        $this->get('/')->assertOk()->assertSee('Your email');
        $this->post(route('subscribe'), ['email' => ' Jane@Example.com '])->assertRedirect()->assertSessionHas('joined');
        $this->post(route('subscribe'), ['email' => 'jane@example.com'])->assertSessionHas('joined');
        $this->post(route('subscribe'), ['email' => 'bot@example.com', 'website' => 'x'])->assertSessionHas('joined');
        $this->post(route('subscribe'), ['email' => 'not an email'])->assertSessionHasErrorsIn('newsletter', 'email');
        $s = Subscriber::sole();
        $this->assertSame('jane@example.com', $s->email);

        // A mail program opening the link changes nothing; pressing the button does
        $this->get(route('newsletter.leave', $s->token))->assertOk()->assertSee('Leave the newsletter?');
        $this->assertNull($s->refresh()->left_at);
        $this->post(route('newsletter.leave', $s->token))->assertOk()->assertSee('You have left');
        $this->assertNotNull($s->refresh()->left_at);
        $this->get('/newsletter/wrong')->assertNotFound();
        $this->assertSame(0, DB::table('page_views')->where('path', 'like', '/newsletter/' . $s->token . '%')->count());
        $this->post(route('subscribe'), ['email' => 'jane@example.com']);
        $this->assertNull($s->refresh()->left_at);
        $this->post(route('subscribe'), ['email' => 'a@example.com'])->assertStatus(429);
    }

    public function test_an_editor_writes_and_an_admin_sends_once_to_everyone(): void
    {
        config(['mail.default' => 'array']);
        $this->as('editor');
        $this->get(route('admin.newsletters.create'), ['X-Pop' => '1'])->assertOk()->assertSee('Write a newsletter');
        $this->post(route('admin.newsletters.store'), ['subject' => 'New bags', 'body' => '<p>Hi</p><script>x</script>'])->assertSessionHasNoErrors();
        $n = Newsletter::sole();
        $this->assertSame('<p>Hi</p>', $n->body);
        $this->get(route('admin.newsletters.show', $n))->assertOk()->assertSee('New bags')->assertSee('Unsubscribe');
        foreach (['start', 'next'] as $a) {
            $this->post(route("admin.newsletters.{$a}", $n))->assertForbidden();
        }
        $this->get(route('admin.subscribers'))->assertForbidden();
        $this->get(route('admin.subscribers.csv'))->assertForbidden();
        Mail::fake();
        $this->post(route('admin.newsletters.test', $n))->assertSessionHas('status');
        Mail::assertSent(NewsletterMail::class, 1);

        $this->as('admin');
        $this->post(route('admin.newsletters.start', $n))->assertSessionHasErrors('status');      // nobody yet
        $this->assertTrue($n->refresh()->isDraft());
        foreach (range(1, 7) as $i) {
            Subscriber::join("p{$i}@example.com", 'Shop');
        }
        Subscriber::where('email', 'p7@example.com')->update(['left_at' => now()]);
        Mail::fake();
        $this->post(route('admin.newsletters.start', $n))->assertSessionHasNoErrors();
        $this->post(route('admin.newsletters.start', $n))->assertSessionHasErrors('status');
        $this->put(route('admin.newsletters.update', $n), ['subject' => 'Changed', 'body' => '<p>x</p>'])->assertSessionHasErrors('status');
        $this->get(route('admin.newsletters'))->assertOk()->assertSee('data-sending');
        $this->postJson(route('admin.newsletters.next', $n))->assertOk()->assertJson(['sent' => 5, 'waiting' => 1, 'done' => false]);
        Subscriber::where('email', 'p6@example.com')->update(['left_at' => now()]);               // leaves halfway
        $this->postJson(route('admin.newsletters.next', $n))->assertOk()->assertJson(['sent' => 5, 'total' => 5, 'done' => true]);
        $this->postJson(route('admin.newsletters.next', $n))->assertOk()->assertJson(['sent' => 5, 'done' => true]);
        Mail::assertSent(NewsletterMail::class, 5);
        $this->assertSame('sent', $n->refresh()->status);
    }

    public function test_the_hourly_limit_and_a_broken_mail_server(): void
    {
        $this->as('admin');
        foreach (range(1, 4) as $i) {
            Subscriber::join("p{$i}@example.com", 'Shop');
        }
        config(['mail.default' => 'log']);
        $this->post(route('admin.newsletters.start', $n = $this->letter()))->assertSessionHasErrors('mail');
        config(['mail.default' => 'array']);
        Content::set(['newsletter_per_hour' => '3']);
        Mail::fake();
        $this->post(route('admin.newsletters.start', $n));
        $this->postJson(route('admin.newsletters.next', $n))->assertJson(['sent' => 3, 'done' => false]);
        $this->assertStringContainsString('limit of 3', $this->postJson(route('admin.newsletters.next', $n))->json('pause'));
        $this->travel(61)->minutes();
        $this->postJson(route('admin.newsletters.next', $n))->assertJson(['sent' => 4, 'done' => true]);

        $this->travel(61)->minutes();
        Mail::swap(new \Illuminate\Mail\MailManager($this->app));
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.scheme' => 'smtp']);
        $this->post(route('admin.newsletters.start', $m = $this->letter()))->assertSessionHasNoErrors();
        $d = $this->postJson(route('admin.newsletters.next', $m))->assertOk()->json();
        $this->assertStringContainsString('mail server', $d['pause']);
        $this->assertSame([0, 4, false], [$d['sent'], $d['waiting'], $d['done']]);              // nobody is lost
    }

    public function test_the_email_itself(): void
    {
        $s = Subscriber::join('jane@example.com', 'Shop');
        $n = Newsletter::create(['subject' => 'Tom & Jerry', 'body' => Html::clean('<p style="text-align:center">Hi</p><img src="uploads/blog/a.jpg"><iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>')]);
        config(['mail.default' => 'array']);
        $sent = Mail::to($s->email)->send(new NewsletterMail($n, $s))->getOriginalMessage();
        $this->assertSame('Tom & Jerry', $sent->getSubject());
        $this->assertStringContainsString(route('newsletter.leave', $s->token), $sent->getHeaders()->get('List-Unsubscribe')->getBodyAsString());
        foreach (['text-align:center', 'src="' . asset('uploads/blog/a.jpg') . '"', 'https://youtu.be/dQw4w9WgXcQ', route('newsletter.leave', $s->token)] as $x) {
            $this->assertStringContainsString($x, $sent->getHtmlBody());
        }
        $this->assertStringNotContainsString('<iframe', $sent->getHtmlBody());
        $this->assertStringContainsString(route('newsletter.leave', $s->token), $sent->getTextBody());
    }

    public function test_adding_people_and_starting_from_a_blog_post(): void
    {
        $this->as('admin');
        Subscriber::join('left@example.com', 'Shop')->update(['left_at' => now()]);
        $this->post(route('admin.subscribers.add'), ['emails' => 'a@example.com'])->assertSessionHasErrors('agreed');
        $this->post(route('admin.subscribers.add'), ['emails' => "a@example.com, B@example.com\nleft@example.com nonsense a@example.com", 'agreed' => 1])->assertSessionHas('status');
        $this->assertSame(['a@example.com', 'b@example.com'], Subscriber::active()->pluck('email')->all());
        $this->get(route('admin.subscribers', ['left' => 1]))->assertOk()->assertSee('left@example.com')->assertDontSee('b@example.com');
        $this->assertStringContainsString('b@example.com', $this->get(route('admin.subscribers.csv'))->streamedContent());
        $p = new Post(['title' => 'How it is made', 'body' => '<p>Slowly</p>', 'photo' => 'uploads/blog/x.jpg', 'live' => true, 'goes_live_at' => now()->subDay()]);
        $p->slug = 'how';
        $p->save();
        $this->get(route('admin.newsletters.create', ['post' => $p->id]), ['X-Pop' => '1'])->assertOk()->assertSee('How it is made')->assertSee('Read the whole story');
        $this->post(route('admin.newsletters.store'), ['subject' => 'x', 'body' => '<p>y</p>', 'post' => $p->id])->assertSessionHasNoErrors();
        $this->assertSame('uploads/blog/x.jpg', Newsletter::sole()->photo);
    }
}
