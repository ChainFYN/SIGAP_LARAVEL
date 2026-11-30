@extends('auth.layouts.split')

@section('title', 'Masuk - SIGAP Warga | Kab. Jember')

@section('content')
    {{-- Header --}}
    <div class="text-center mb-7">
        <h2 class="text-2xl xl:text-[26px] font-extrabold text-slate-900 tracking-tight">Masuk Portal SIGAP</h2>
        <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">
            Sistem Informasi Pelaporan Kerusakan Jalan (SIGAP) Kab. Jember
        </p>
    </div>

    {{-- Alert messages --}}
    @if (session('success'))
        <div class="bg-emerald-50/90 border border-emerald-200/80 text-emerald-700 text-xs rounded-2xl p-3.5 mb-5 flex items-start gap-2.5">
            <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('status'))
        <div class="bg-sky-50/90 border border-sky-200/80 text-sky-700 text-xs rounded-2xl p-3.5 mb-5 flex items-start gap-2.5">
            <i class="fa-solid fa-circle-info text-sky-500 mt-0.5 text-sm"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="bg-red-50/90 border border-red-200/80 text-red-700 text-xs rounded-2xl p-3.5 mb-5 flex items-start gap-2.5">
            <i class="fa-solid fa-circle-exclamation text-red-500 mt-0.5 text-sm"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="bg-red-50/90 border border-red-200/80 text-red-700 text-xs rounded-2xl p-3.5 mb-5 space-y-1">
            @foreach ($errors->all() as $error)
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-red-500"></i>
                    <span>{{ $error }}</span>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Login Form --}}
    <form action="{{ route('warga.login') }}" method="POST" class="space-y-3">
        @csrf

        {{-- NIK / Email --}}
        <div>
            <label for="login" class="block text-xs font-bold text-slate-700 mb-1.5">NIK atau Email</label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                    <i class="fa-regular fa-id-card text-sm"></i>
                </div>
                <input type="text"
                       name="login"
                       id="login"
                       value="{{ old('login') }}"
                       required
                       placeholder="Masukkan NIK atau Email Anda"
                       class="w-full pl-11 pr-4 py-3 text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 placeholder-slate-400 transition-all">
            </div>
            <span class="text-[11px] text-slate-400 block mt-1">Gunakan 16 digit NIK atau alamat email terdaftar</span>
        </div>

        {{-- Password --}}
        <div>
            <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi</label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                    <i class="fa-solid fa-lock text-sm"></i>
                </div>
                <input type="password"
                       name="password"
                       id="password"
                       required
                       placeholder="Minimal 8 karakter"
                       class="w-full pl-11 pr-11 py-3 text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 placeholder-slate-400 transition-all">
                <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-blue-600 focus:outline-none cursor-pointer transition-colors">
                    <i id="password-toggle-icon" class="fa-regular fa-eye text-sm"></i>
                </button>
            </div>
            <div class="flex justify-end mt-1">
                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition-colors">
                    Lupa Password?
                </a>
            </div>
        </div>

        {{-- Submit --}}
        <div class="pt-1">
            <button type="submit" class="w-full py-3.5 px-5 rounded-2xl blue-btn active:scale-[0.99] text-white text-sm font-bold transition-all flex items-center justify-center gap-2.5 cursor-pointer">
                <span>Masuk ke Akun SIGAP</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </button>
        </div>
    </form>

    {{-- Register link --}}
    <div class="mt-8 pt-6 border-t border-slate-100 text-center">
        <p class="text-xs text-slate-500">
            Belum memiliki akun warga?
            <a href="{{ route('warga.register') }}" class="font-bold text-blue-600 hover:text-blue-800 transition-colors ml-1">
                Daftar sekarang &rarr;
            </a>
        </p>
    </div>
@endsection

@push('scripts')
<script>
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const icon = document.getElementById('password-toggle-icon');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
</script>
@endpush
