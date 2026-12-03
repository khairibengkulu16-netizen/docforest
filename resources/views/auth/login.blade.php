@extends('layouts.auth', ['pageTitle' => 'Masuk'])

@section('content')
<h2 class="text-[30px] font-bold tracking-[-0.03em]">Selamat datang kembali</h2>
<p class="muted mt-1.5">Masuk untuk memantau risiko konflik manusia–satwa liar.</p>

<form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" x-data="{show:false, busy:false}" @submit="busy=true">
    @csrf
    <label class="form-label">Alamat email
        <span class="relative block mt-1.5">
            <x-ui.icon name="mail" class="w-[18px] h-[18px] muted absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@instansi.go.id"
                   class="input-dark !pl-11 !py-3 @error('email') !border-[#e5484d] @enderror" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
        </span>
    </label>
    @error('email')<p class="text-sm text-[#ff8f86] -mt-3 flex items-center gap-1.5"><x-ui.icon name="alert" class="w-4 h-4" />{{ $message }}</p>@enderror

    <label class="form-label">Kata sandi
        <span class="relative block mt-1.5">
            <x-ui.icon name="lock" class="w-[18px] h-[18px] muted absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input :type="show ? 'text' : 'password'" name="password" required autocomplete="current-password" placeholder="••••••••" class="input-dark !pl-11 !pr-11 !py-3">
            <button type="button" @click="show=!show" class="absolute right-2 top-1/2 -translate-y-1/2 icon-btn !w-8 !h-8" :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"><x-ui.icon name="eye" class="w-[18px] h-[18px]" /></button>
        </span>
    </label>

    <label class="flex items-center gap-2.5 text-sm cursor-pointer select-none">
        <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }} class="w-4 h-4 accent-[#22a052]"> Ingat saya di perangkat ini
    </label>

    <button class="btn-green w-full !py-3 !text-[15px]" :disabled="busy">
        <span x-text="busy ? 'Memeriksa…' : 'Masuk'"></span><x-ui.icon name="arrow-right" class="w-4 h-4" x-show="!busy" />
    </button>
</form>

<p class="text-sm muted mt-8 text-center">Belum punya akun? <a href="{{ route('register') }}" class="green font-semibold hover:underline">Daftar sebagai operator</a></p>
@endsection
