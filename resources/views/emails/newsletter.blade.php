<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $letter->subject }}</title></head><body style="margin:0;background:#f4eff7;font-family:Arial,sans-serif;color:#2a143a;font-size:17px;line-height:1.6">
@if ($letter->intro)<div style="display:none;max-height:0;overflow:hidden">{{ $letter->intro }}</div>@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4eff7"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff">
<tr><td style="background:#8042a3;padding:22px 28px;font-family:Georgia,serif;font-size:25px"><a href="{{ route('home') }}" style="color:#ffffff;text-decoration:none">{{ $c->shop_name }}</a></td></tr>
<tr><td style="height:6px;background:#f5b82e;font-size:0;line-height:0">&nbsp;</td></tr>
@if ($letter->photo)<tr><td><img src="{{ \App\Support\Media::url($letter->photo) }}" alt="" width="600" style="display:block;width:100%;height:auto;border:0"></td></tr>@endif
<tr><td style="padding:30px 28px 14px"><h1 style="margin:0 0 18px;font-size:29px;line-height:1.2">{{ $letter->subject }}</h1>{!! \App\Support\Html::mail($letter->body) !!}</td></tr>
<tr><td style="padding:0 28px 32px"><a href="{{ route('shop') }}" style="display:inline-block;background:#8042a3;color:#ffffff;padding:14px 24px;text-decoration:none;font-weight:bold">Visit the shop</a></td></tr>
<tr><td style="background:#2a143a;color:#e5d8ec;padding:22px 28px;font-size:15px">{{ $c->newsletter_foot }}<br>You get this because you subscribed. <a href="{{ $leave }}" style="color:#8fe3d7">Unsubscribe</a></td></tr>
</table></td></tr></table></body></html>
