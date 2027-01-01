{!! $letter->subject !!}

{!! \App\Support\Html::text(str_replace(['</p>', '</li>', '</h2>', '</h3>'], ["\n\n"], $letter->body)) !!}

Visit the shop: {!! route('shop') !!}

{!! $c->newsletter_foot !!}
You get this because you subscribed. Unsubscribe: {!! $leave !!}
