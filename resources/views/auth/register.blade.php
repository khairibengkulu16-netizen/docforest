@extends('layouts.auth', ['pageTitle' => 'Daftar'])

@section('content')
<h2 class="text-[30px] font-bold tracking-[-0.03em]">Daftar akun operator</h2>
<p class="muted mt-1.5">Akun baru aktif setelah disetujui admin.</p>

<form method="POST" action="{{ route('register') }}" class="mt-7 space-y-4" x-data="{show:false, busy:false, pw:''}" @submit="busy=true">
    @csrf
    @foreach([
        ['name', 'Nama lengkap', 'text', 'user', 'name', 'mis. Rahmat Hidayat'],
        ['email', 'Alamat email', 'email', 'mail', 'email', 'nama@instansi.go.id'],
    ] as [$n, $label, $type, $icon, $ac, $ph])
        <label class="form-label">{{ $label }}
            <span class="relative block mt-1.5">
                <x-ui.icon :name="$icon" class="w-[18px] h-[18px] muted absolute left-3.5 top-1/2 -translate-y-1/2" />
                <input type="{{ $type }}" name="{{ $n }}" value="{{ old($n) }}" required autocomplete="{{ $ac }}" placeholder="{{ $ph }}" class="input-dark !pl-11 !py-3 @error($n) !border-[#e5484d] @enderror">
            </span>
        </label>
        @error($n)<p class="text-sm text-[#ff8f86] -mt-2 flex items-center gap-1.5"><x-ui.icon name="alert" class="w-4 h-4" />{{ $message }}</p>@enderror
    @endforeach

    <div class="grid grid-cols-2 gap-3">
        <label class="form-label">Kata sandi
            <input :type="show ? 'text' : 'password'" name="password" x-model="pw" required minlength="6" autocomplete="new-password" placeholder="Min. 6 karakter" class="input-dark !py-3 mt-1.5 @error('password') !border-[#e5484d] @enderror">
        </label>
        <label class="form-label">Ulangi kata sandi
            <input :type="show ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••" class="input-dark !py-3 mt-1.5">
        </label>
    </div>
    <div class="flex items-center gap-2 -mt-1">
        <div class="flex-1 progress !h-1"><span :style="`width:${Math.min(100, pw.length * 10)}%;background:${pw.length >= 10 ? '#5fd38a' : pw.length >= 6 ? '#f2c94c' : '#e5484d'}`"></span></div>
        <button type="button" @click="show=!show" class="text-xs muted hover:text-white" x-text="show ? 'Sembunyikan' : 'Tampilkan'"></button>
    </div>
    @error('password')<p class="text-sm text-[#ff8f86] flex items-center gap-1.5"><x-ui.icon name="alert" class="w-4 h-4" />{{ $message }}</p>@enderror

    <label class="flex items-start gap-2.5 text-sm cursor-pointer select-none pt-1">
        <input type="checkbox" name="terms" required class="w-4 h-4 mt-0.5 accent-[#22a052]"> <span class="muted">Saya akan menggunakan data ini untuk keperluan pemantauan dan mitigasi konflik satwa.</span>
    </label>

    <button class="btn-green w-full !py-3 !text-[15px] !mt-6" :disabled="busy"><span x-text="busy ? 'Mendaftarkan…' : 'Daftar'"></span><x-ui.icon name="arrow-right" class="w-4 h-4" x-show="!busy" /></button>
</form>

<p class="text-sm muted mt-7 text-center">Sudah punya akun? <a href="{{ route('login') }}" class="green font-semibold hover:underline">Masuk</a></p>
@endsection
