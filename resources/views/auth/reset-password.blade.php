@extends('auth.layouts.split')

@section('title', 'Reset Kata Sandi - SIGAP | Kab. Jember')

@section('content')
    {{-- Header --}}
    <div class="text-center mb-7">
        <h2 class="text-2xl xl:text-[26px] font-extrabold text-slate-900 tracking-tight">Atur Ulang Kata Sandi</h2>
        <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">
            Masukkan kode OTP 6 digit dari email Anda dan buat kata sandi baru.
        </p>
    </div>

    {{-- Alert messages --}}
    @if (session('status'))
        <div class="bg-emerald-50/90 border border-emerald-200/80 text-emerald-700 text-xs rounded-2xl p-3.5 mb-5 flex items-start gap-2.5">
            <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 text-sm"></i>
            <span>{{ session('status') }}</span>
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

    {{-- Form --}}
    <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Email</label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                    <i class="fa-regular fa-envelope text-sm"></i>
                </div>
                <input type="email"
                       name="email"
                       id="email"
                       value="{{ old('email', $email) }}"
                       required
                       placeholder="nama@email.com"
                       class="w-full pl-11 pr-4 py-3 text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 placeholder-slate-400 transition-all">
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="otp" class="block text-xs font-bold text-slate-700">Kode OTP (6 Digit)</label>
                <span class="text-[11px] text-slate-400">Berlaku 10 menit</span>
            </div>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                    <i class="fa-solid fa-hashtag text-sm"></i>
                </div>
                <input type="text"
                       name="otp"
                       id="otp"
                       value="{{ old('otp') }}"
                       required
                       maxlength="6"
                       pattern="[0-9]{6}"
                       inputmode="numeric"
                       autocomplete="one-time-code"
                       placeholder="123456"
                       class="w-full pl-11 pr-4 py-3 text-base tracking-[0.3em] font-mono font-bold text-center rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-900 placeholder:tracking-normal placeholder:font-sans placeholder:text-xs placeholder:font-normal transition-all">
            </div>
            <span class="text-[10px] text-slate-400 block mt-1">Masukkan 6 digit angka yang dikirim ke email Anda</span>
        </div>

        <div>
            <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi Baru</label>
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
                <button type="button" onclick="togglePasswordVisibility('password', 'password-toggle-icon-1')" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-blue-600 focus:outline-none cursor-pointer transition-colors">
                    <i id="password-toggle-icon-1" class="fa-regular fa-eye text-sm"></i>
                </button>
            </div>
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">Konfirmasi Kata Sandi Baru</label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                    <i class="fa-solid fa-lock-open text-sm"></i>
                </div>
                <input type="password"
                       name="password_confirmation"
                       id="password_confirmation"
                       required
                       placeholder="Ulangi kata sandi baru"
                       class="w-full pl-11 pr-11 py-3 text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 placeholder-slate-400 transition-all">
                <button type="button" onclick="togglePasswordVisibility('password_confirmation', 'password-toggle-icon-2')" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-blue-600 focus:outline-none cursor-pointer transition-colors">
                    <i id="password-toggle-icon-2" class="fa-regular fa-eye text-sm"></i>
                </button>
            </div>
        </div>

        <div class="pt-2">
            <button type="submit" class="w-full py-3.5 px-5 rounded-2xl blue-btn active:scale-[0.99] text-white text-sm font-bold transition-all flex items-center justify-center gap-2.5 cursor-pointer">
                <span>Perbarui Kata Sandi</span>
                <i class="fa-solid fa-check text-xs"></i>
            </button>
        </div>
    </form>

    <div class="mt-7 pt-5 border-t border-slate-100 flex items-center justify-between text-xs">
        <a href="{{ route('password.request') }}" class="text-blue-600 hover:text-blue-800 font-semibold transition-colors">
            <i class="fa-solid fa-rotate-right mr-1"></i>Kirim ulang OTP
        </a>
        <a href="{{ route('warga.login') }}" class="font-bold text-blue-600 hover:text-blue-800 transition-colors">
            Kembali ke Masuk
        </a>
    </div>
@endsection

@push('scripts')
<script>
    function togglePasswordVisibility(fieldId, iconId) {
        const input = document.getElementById(fieldId);
        const icon = document.getElementById(iconId);
        if (!input || !icon) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
</script>
@endpush
