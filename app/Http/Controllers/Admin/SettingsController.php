<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\TestMail;
use App\Support\{Content, Media, Pop, SafeMail};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** "Site settings": who the shop is, how orders arrive, social links, Google, logos. Admins only. */
class SettingsController extends Controller
{
    public function edit(Request $request)
    {
        $sections = array_keys(Content::SETTINGS);
        $section = in_array($request->query('section'), $sections, true) ? $request->query('section') : $sections[0];

        return view('admin.settings', ['sections' => $sections, 'section' => $section, 'fields' => Content::SETTINGS[$section]]);
    }

    public function update(Request $request)
    {
        $section = (string) $request->input('section');
        abort_unless(isset(Content::SETTINGS[$section]), 404);
        $fields = Content::SETTINGS[$section];
        $data = $request->validate(Content::rules($fields), ['url' => 'Links must start with https://'], array_map(fn ($f) => strtolower($f[0]), $fields));
        if (isset($data['opening_hours']) && count(Content::hoursForSchema($data['opening_hours'])) !== count(array_filter(array_map('trim', preg_split('/\R/', $data['opening_hours']))))) {
            throw ValidationException::withMessages(['opening_hours' => 'Write each line of the opening hours like Mo-Fr 08:00-17:00 or Sa 09:00-13:00.']);
        }
        $save = [];
        foreach ($fields as $key => [, $type, $default]) {
            if ($type !== 'image') {
                $save[$key] = trim((string) ($data[$key] ?? ''));
            } elseif ($request->hasFile($key)) {
                $save[$key] = Media::replace($request->file($key), Content::get($key), 'shop');
            } elseif ($request->boolean("original_{$key}")) {
                Media::delete(Content::get($key));
                $save[$key] = $default;
            }
        }
        Content::set($save);

        return Pop::saved(route('admin.settings', ['section' => $section]), 'Saved.');
    }

    /** Shows straight away whether order emails can leave this server */
    public function testMail()
    {
        $to = Content::get('order_email');
        if ($to === '') {
            throw ValidationException::withMessages(['order_email' => 'Fill in the email that receives every order first, and save.']);
        }
        if (config('mail.default') === 'log') {
            return back()->withErrors(['mail' => 'Email is not set up yet: MAIL_MAILER is "log" in the .env file, so nothing leaves the server.']);
        }

        return SafeMail::to($to, new TestMail)
            ? back()->with('status', "A test email was sent to {$to}. Check the inbox and the spam folder.")
            : back()->withErrors(['mail' => 'The email could not be sent. Check the MAIL_ lines in the .env file: ' . \Illuminate\Support\Str::limit((string) SafeMail::$why, 200)]);
    }
}
