@extends('layouts.app', ['pageTitle' => 'Pengaturan'])

@section('content')
<x-ui.page-header title="Pengaturan Akun" subtitle="Perbarui nama tampilan dan kata sandi Anda." />

<div class="grid grid-cols-1 xl:grid-cols-[320px_1fr] gap-4 max-w-5xl stagger">
    <section class="glass p-6 self-start text-center">
        <img class="w-20 h-20 rounded-[22px] mx-auto border border-white/20" src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=1f7a45&color=fff&bold=true&size=160" alt="Foto profil {{ $user->name }}">
        <div class="text-lg font-bold mt-3">{{ $user->name }}</div>
        <div class="text-sm muted">{{ $user->email }}</div>
        <span class="chip mt-3"><x-ui.icon name="admin" class="w-3.5 h-3.5" />{{ $user->role === 'admin' ? 'Administrator' : 'Operator' }}</span>
        <dl class="text-sm text-left mt-5 divide-y divide-white/5 border-t border-white/5">
            <div class="flex justify-between py-2.5"><dt class="muted">Bergabung</dt><dd>{{ $user->created_at?->translatedFormat('d M Y') ?? '–' }}</dd></div>
            <div class="flex justify-between py-2.5"><dt class="muted">Data konflik diinput</dt><dd class="num">{{ \App\Models\ConflictIncident::where('user_id', $user->id)->count() }}</dd></div>
            <div class="flex justify-between py-2.5"><dt class="muted">Dokumen diunggah</dt><dd class="num">{{ $user->documents()->count() }}</dd></div>
        </dl>
    </section>

    <form method="POST" action="{{ route('profile.update') }}" class="glass p-6 space-y-6" x-data="{show:false}">
        @csrf @method('PUT')
        <div>
            <h2 class="section-title flex items-center gap-2"><x-ui.icon name="user" class="w-5 h-5 green" />Profil</h2>
            <label class="form-label mt-3">Nama tampilan<input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" class="input-dark mt-1.5 @error('name') !border-[#e5484d] @enderror"></label>
            <label class="form-label mt-4">Email <span class="muted font-normal">· tidak dapat diubah</span><input type="email" value="{{ $user->email }}" disabled class="input-dark mt-1.5 opacity-60 cursor-not-allowed"></label>
        </div>
        <div class="border-t border-white/5 pt-6">
            <h2 class="section-title flex items-center gap-2"><x-ui.icon name="lock" class="w-5 h-5 green" />Keamanan</h2>
            <p class="text-sm muted mt-1">Kosongkan bila tidak ingin mengganti kata sandi.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
                <label class="form-label">Kata sandi baru<input :type="show ? 'text' : 'password'" name="password" minlength="6" autocomplete="new-password" class="input-dark mt-1.5 @error('password') !border-[#e5484d] @enderror"></label>
                <label class="form-label">Konfirmasi kata sandi<input :type="show ? 'text' : 'password'" name="password_confirmation" autocomplete="new-password" class="input-dark mt-1.5"></label>
            </div>
            <label class="flex items-center gap-2 text-sm muted mt-3 cursor-pointer"><input type="checkbox" x-model="show" class="w-4 h-4 accent-[#22a052]">Tampilkan kata sandi</label>
            @error('password')<p class="text-sm text-[#ff8f86] mt-2 flex items-center gap-1.5"><x-ui.icon name="alert" class="w-4 h-4" />{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-3 border-t border-white/5 pt-5"><button class="btn-green"><x-ui.icon name="check" class="w-4 h-4" />Simpan Perubahan</button><a href="{{ route('home') }}" class="btn-ghost">Batal</a></div>
    </form>
</div>
@endsection
