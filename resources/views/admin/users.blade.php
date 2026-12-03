@extends('layouts.app')

@section('content')
<!-- Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-900">Manajemen User</h1>
    <p class="text-gray-600 mt-2">Kelola akun pengguna dan persetujuan pendaftaran baru</p>
</div>

<!-- Statistics -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-blue-100 rounded-lg">
                <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 8.646 4 4 0 010-8.646M12 1C6.477 1 2 5.477 2 11s4.477 10 10 10 10-4.477 10-10S17.523 1 12 1z" />
                </svg>
            </div>
            <span class="text-xs font-semibold text-blue-600 bg-blue-50 px-3 py-1 rounded-full">Total</span>
        </div>
        <h3 class="text-gray-600 text-sm font-medium mb-1">Total User</h3>
        <p class="text-3xl font-bold text-gray-900">{{ $pending->count() + $approved->count() + $adminCount }}</p>
    </div>

    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-amber-100 rounded-lg">
                <svg class="h-6 w-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4v.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <span class="text-xs font-semibold text-amber-600 bg-amber-50 px-3 py-1 rounded-full badge-pulse">Pending</span>
        </div>
        <h3 class="text-gray-600 text-sm font-medium mb-1">Menunggu Persetujuan</h3>
        <p class="text-3xl font-bold text-gray-900">{{ $pending->count() }}</p>
    </div>

    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-emerald-100 rounded-lg">
                <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full">Aktif</span>
        </div>
        <h3 class="text-gray-600 text-sm font-medium mb-1">User Aktif</h3>
        <p class="text-3xl font-bold text-gray-900">{{ $approved->count() }}</p>
    </div>

    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-emerald-100 rounded-lg">
                <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </div>
            <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full">Admin</span>
        </div>
        <h3 class="text-gray-600 text-sm font-medium mb-1">Administrator</h3>
        <p class="text-3xl font-bold text-gray-900">{{ $adminCount }}</p>
    </div>
</div>

<!-- Pending Approvals Section -->
@if($pending->count() > 0)
    <div class="mb-8">
        <div class="mb-4">
            <h2 class="text-xl font-bold text-gray-900 flex items-center space-x-2">
                <svg class="h-6 w-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4v.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Menunggu Persetujuan</span>
                <span class="text-xs font-semibold bg-amber-100 text-amber-700 px-2 py-1 rounded-full">{{ $pending->count() }}</span>
            </h2>
        </div>

        <div class="overflow-x-auto rounded-xl border border-gray-100 shadow-sm">
            <table class="w-full divide-y divide-gray-200">
                <thead class="bg-gradient-to-r from-amber-50 to-orange-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Nama Pengguna</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Email</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Tanggal Daftar</th>
                        <th class="px-6 py-4 text-right text-sm font-semibold text-gray-900">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($pending as $user)
                        <tr class="hover:bg-amber-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-3">
                                    <img class="h-10 w-10 rounded-full" src="{{ 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=fbbf24&color=fff' }}" alt="{{ $user->name }}">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $user->name }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $user->email }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $user->created_at->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <form method="POST" action="{{ route('admin.users.approve', $user) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center space-x-1 px-4 py-2 bg-emerald-100 text-emerald-700 hover:bg-emerald-200 rounded-lg transition-colors text-sm font-medium">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Setujui</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<!-- Approved Users Section -->
@if($approved->count() > 0)
    <div>
        <div class="mb-4">
            <h2 class="text-xl font-bold text-gray-900 flex items-center space-x-2">
                <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>User Aktif</span>
                <span class="text-xs font-semibold bg-emerald-100 text-emerald-700 px-2 py-1 rounded-full">{{ $approved->count() }}</span>
            </h2>
        </div>

        <div class="overflow-x-auto rounded-xl border border-gray-100 shadow-sm">
            <table class="w-full divide-y divide-gray-200">
                <thead class="bg-gradient-to-r from-emerald-50 to-green-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Nama Pengguna</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Email</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Role</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Terdaftar</th>
                        <th class="px-6 py-4 text-right text-sm font-semibold text-gray-900">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($approved as $user)
                        <tr class="hover:bg-emerald-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-3">
                                    <img class="h-10 w-10 rounded-full" src="{{ 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=10b981&color=fff' }}" alt="{{ $user->name }}">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $user->name }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $user->email }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium" :class="'{{ $user->role }}' === 'admin' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700'">
                                    {{ $user->role === 'admin' ? '👨‍💼 Admin' : '👤 User' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $user->created_at->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div x-data="{ open: false }" class="relative">
                                    <button @click="open = !open" class="inline-flex items-center px-3 py-2 text-gray-600 hover:text-gray-900 text-sm font-medium rounded-lg hover:bg-gray-100 transition-colors">
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                        </svg>
                                    </button>
                                    <div x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-32 bg-white rounded-lg shadow-lg ring-1 ring-gray-200 py-1 z-10 animate-fade-in">
                                        @if($user->role === 'staff' || $user->role === 'user')
                                            <form method="POST" action="{{ route('admin.users.delete', $user) }}" onsubmit="return confirm('Hapus akun {{ $user->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                                    🗑️ Hapus Akun
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
