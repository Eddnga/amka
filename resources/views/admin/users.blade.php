@extends('admin.layout')
@section('title', 'People')
@section('content')
<div class="bar"><h1>People</h1><button class="btn" data-open="new">Add a person</button></div>
<section class="card flush"><div class="scroll"><table><thead><tr><th>Name</th><th>Can use</th><th>Last signed in</th><th></th></tr></thead><tbody>@foreach ($users as $x)<tr><td><b>{{ $x->name }}</b><br><span class="soft">{{ $x->email }}</span></td><td>{{ \App\Models\User::ROLES[$x->role] }}@if (! $x->active)<br><span class="tag bad">Switched off</span>@endif</td><td>{{ $x->last_login_at?->diffForHumans() ?? 'Never' }}</td><td class="r"><button class="btn alt" data-open="edit" data-action="{{ route('admin.users.update', $x) }}" data-fill="{{ json_encode(['name' => $x->name, 'email' => $x->email, 'role' => $x->role, 'active' => $x->active]) }}">Edit</button></td></tr>@endforeach</tbody></table></div></section>
@foreach (['new' => 'Add a person', 'edit' => 'Edit person'] as $id => $t)<x-modal :id="$id" :title="$t"><form method="post" action="{{ route('admin.users.store') }}">@csrf @if ($id === 'edit')@method('PUT')@endif
<label class="f">Name<input name="name" required maxlength="120"></label><label class="f">Email<input type="email" name="email" required></label><label class="f">Can use<select name="role">@foreach (\App\Models\User::ROLES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
<label class="f">Password<small>{{ $id === 'edit' ? 'Leave empty to keep the one they have' : '10 characters or more' }}</small><input type="password" name="password" minlength="10" autocomplete="new-password" @required($id === 'new')></label>
@if ($id === 'edit')<label class="check"><input type="checkbox" name="active" value="1">Can sign in</label>@endif<button class="btn">Save</button></form></x-modal>@endforeach
@endsection
