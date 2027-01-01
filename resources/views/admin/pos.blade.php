<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><meta name="csrf-token" content="{{ csrf_token() }}"><title>POS · {{ $c->shop_name }}</title>
<link rel="icon" href="{{ asset('images/icon-512.png') }}"><link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}"><link rel="stylesheet" href="{{ asset('css/pos.css') }}?v={{ @filemtime(public_path('css/pos.css')) }}"></head>
<body>
<div class="pos">
<section class="shelf" aria-label="Products">
    <div class="ptop"><a href="{{ route('admin.home') }}" class="btn alt">Exit</a><img src="{{ asset('images/mark.png') }}" alt=""><input type="search" id="find" placeholder="Search or scan a code" aria-label="Search or scan" autofocus autocomplete="off"></div>
    <div class="chips" id="chips"><button aria-pressed="true" data-cat="">All</button>@foreach ($categories as $cat)<button aria-pressed="false" data-cat="{{ $cat->id }}">{{ $cat->name }}</button>@endforeach</div>
    <div class="tiles" id="tiles"></div>
</section>
<section class="till" id="till" aria-label="This sale">
    <header><h1 style="font-size:21px">This sale</h1><div class="acts"><button class="link" id="clear">Clear</button><button class="btn alt" id="back" hidden>Back</button></div></header>
    <div class="lines" id="lines"></div>
    <div class="pay">
        <details><summary>Discount or customer</summary><div><label class="f">Discount (KSh)<input type="number" min="0" id="discount" inputmode="decimal"></label><div class="g2"><label class="f">Name<input id="customer" maxlength="120"></label><label class="f">Phone<input id="phone" type="tel" maxlength="40"></label></div></div></details>
        <div class="tot"><span>Total</span><b id="total">KSh 0</b></div>
        <div class="ways" id="ways">@foreach (\App\Models\Payment::METHODS as $k => $l)<button data-m="{{ $k }}" aria-pressed="{{ $k === 'cash' ? 'true' : 'false' }}">{{ $k === 'bank' ? 'Bank' : $l }}</button>@endforeach</div>
        <label class="f" id="cashf">Cash received<input type="number" id="cash" min="0" inputmode="decimal"></label>
        <label class="f" id="reff" hidden>M-Pesa code<input id="ref" maxlength="60" autocapitalize="characters" autocomplete="off"></label>
        <p class="change" id="change" aria-live="polite"></p>
        <p class="flash bad" id="err" role="alert" hidden></p>
        <button class="btn big" id="sell" disabled>Complete sale</button>
    </div>
</section>
<button class="btn cartbar" id="cartbar"><span id="cb1">0 items</span><span id="cb2">KSh 0</span></button>
</div>
<dialog id="done"><div class="body" style="text-align:center;padding:30px"><h2 style="font-size:26px">Sale complete</h2><p id="dtext" style="font-size:19px"></p><p class="change" id="dchange" style="font-size:30px"></p><a class="btn alt" id="dprint" target="_blank">Print receipt</a><button class="btn big" id="dnext" style="min-height:58px">Next sale</button></div></dialog>
<script id="data" type="application/json">{!! json_encode($items, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
<script>
const $=i=>document.getElementById(i),URLSELL=@json(route('admin.pos.sell')),NONE=@json(asset('images/mark.png')),CSRF=document.querySelector('[name=csrf-token]').content;
let items=JSON.parse($('data').textContent),cat='',method='cash',busy=false,token,cart=new Map();
const fmt=n=>'KSh '+(Math.round(n*100)/100).toLocaleString('en-KE'),esc=s=>String(s??'').replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
const newToken=()=>token=[...crypto.getRandomValues(new Uint8Array(20))].map(b=>b.toString(16).padStart(2,'0')).join('');
const item=id=>items.find(i=>i.id===id);
// A half-finished sale survives a refresh on this device
const save=()=>{try{sessionStorage.setItem('amka-sale',JSON.stringify({cart:[...cart],token}))}catch{}};
try{const s=JSON.parse(sessionStorage.getItem('amka-sale'));cart=new Map((s?.cart||[]).filter(([id])=>item(id)));token=s?.token}catch{}
token||newToken();
const sub=()=>[...cart].reduce((t,[id,q])=>t+item(id).price*q,0),total=()=>Math.max(0,sub()-(+$('discount').value||0));
function tiles(){const q=$('find').value.trim().toLowerCase(),l=items.filter(i=>(!cat||i.category==cat)&&(!q||(i.name+' '+i.sku).toLowerCase().includes(q)));
  $('tiles').innerHTML=l.map(i=>{const left=i.stock-(cart.get(i.id)||0);return `<button class="tile" data-id="${i.id}" ${left<1?'disabled':''}><div class="pic"><img ${i.photo?'':'class="none"'} src="${esc(i.photo||NONE)}" alt="" loading="lazy"></div><span>${esc(i.name)}<b>${fmt(i.price)}</b><small>${i.stock<1?'None in stock':left<1?'All in this sale':left+' left'}</small></span></button>`}).join('')||'<p class="soft" style="grid-column:1/-1;padding:30px 0">Nothing found.</p>'}
function sale(){let n=0;$('lines').innerHTML=[...cart].map(([id,q])=>{const i=item(id);n+=q;return `<div class="pl" data-id="${id}"><span>${esc(i.name)}<br><small class="soft">${fmt(i.price)} each</small></span><b class="r">${fmt(i.price*q)}</b><div class="q"><button data-d="-1" aria-label="One less">−</button><input type="number" min="0" max="${i.stock}" value="${q}" aria-label="Quantity"><button data-d="1" aria-label="One more">+</button></div><button class="link" data-rm>Remove</button></div>`}).join('')||'<p class="none">Tap a product to add it.</p>';
  $('cb1').textContent=n+(n===1?' item':' items');money();save()}
function money(){const t=total(),c=+$('cash').value||0;$('total').textContent=$('cb2').textContent=fmt(t);
  $('change').textContent=method==='cash'&&$('cash').value!==''&&cart.size?(c>=t?'Change: '+fmt(c-t):'Short by '+fmt(t-c)):'';
  $('sell').disabled=busy||!cart.size||(method==='cash'&&($('cash').value===''||c<t))||(method==='mpesa'&&!$('ref').value.trim());}
function set(id,q){const i=item(id);q=Math.max(0,Math.min(q|0,i.stock));q?cart.set(id,q):cart.delete(id);$('err').hidden=true;tiles();sale()}
$('tiles').onclick=e=>{const b=e.target.closest('.tile');if(b){const id=+b.dataset.id;set(id,(cart.get(id)||0)+1)}};
$('lines').onclick=e=>{const l=e.target.closest('.pl');if(!l)return;const id=+l.dataset.id;if(e.target.dataset.d)set(id,cart.get(id)+ +e.target.dataset.d);if('rm'in e.target.dataset)set(id,0)};
$('lines').onchange=e=>set(+e.target.closest('.pl').dataset.id,+e.target.value);
$('chips').onclick=e=>{if(e.target.tagName!=='BUTTON')return;cat=e.target.dataset.cat;document.querySelectorAll('#chips button').forEach(b=>b.setAttribute('aria-pressed',b===e.target));tiles()};
$('find').oninput=tiles;
// A barcode scanner types the code and presses Enter
$('find').onkeydown=e=>{if(e.key!=='Enter')return;const q=$('find').value.trim().toLowerCase(),hit=items.find(i=>i.sku.toLowerCase()===q);if(hit&&hit.stock>(cart.get(hit.id)||0)){set(hit.id,(cart.get(hit.id)||0)+1);$('find').value='';tiles()}};
$('ways').onclick=e=>{if(!e.target.dataset.m)return;method=e.target.dataset.m;document.querySelectorAll('#ways button').forEach(b=>b.setAttribute('aria-pressed',b===e.target));$('cashf').hidden=method!=='cash';$('cashf').style.display=method==='cash'?'':'none';$('reff').hidden=method==='cash';$('reff').style.display=method==='cash'?'none':'';$('reff').firstChild.textContent=method==='mpesa'?'M-Pesa code':'Reference (optional)';money()};
$('reff').style.display='none';
['cash','ref','discount'].forEach(i=>$(i).oninput=money);
$('clear').onclick=()=>{if(cart.size&&confirm('Clear this sale?')){cart.clear();newToken();tiles();sale()}};
$('cartbar').onclick=()=>{$('till').classList.add('open');$('back').hidden=false};$('back').onclick=()=>$('till').classList.remove('open');
$('sell').onclick=async()=>{busy=true;money();$('sell').textContent='Saving…';$('err').hidden=true;
  try{const r=await fetch(URLSELL,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':CSRF},body:JSON.stringify({token,items:[...cart].map(([id,qty])=>({id,qty})),discount:+$('discount').value||0,method,reference:$('ref').value.trim()||null,cash:method==='cash'?+$('cash').value:null,customer:$('customer').value||null,phone:$('phone').value||null})});
    const d=await r.json().catch(()=>({}));
    if(!r.ok)throw new Error(r.status===419||r.status===401?'You were signed out. Refresh the page and sign in; this sale is kept.':d.message||'The sale was not saved. Try again.');
    items=d.items;cart.clear();newToken();$('dtext').textContent=d.number+', '+fmt(d.total);$('dchange').textContent=d.change>0?'Change: '+fmt(d.change):'';$('dprint').href=d.receipt+'?print=1';
    ['cash','ref','discount','customer','phone','find'].forEach(i=>$(i).value='');tiles();sale();$('done').showModal();$('dnext').focus()}
  catch(e){$('err').textContent=e instanceof TypeError?'No connection. Check the internet and press Complete sale again; it will not be charged twice.':e.message;$('err').hidden=false}
  busy=false;$('sell').textContent='Complete sale';money()};
$('dnext').onclick=()=>{$('done').close();$('till').classList.remove('open');$('find').focus()};
tiles();sale();
</script></body></html>
