@extends('auth.layouts.split')

@section('title', 'Lupa Kata Sandi - SIGAP | Kab. Jember')

@section('content')
    {{-- Header --}}
    <div class="text-center mb-7">
        <h2 class="text-2xl xl:text-[26px] font-extrabold text-slate-900 tracking-tight">Lupa Kata Sandi?</h2>
        <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">
            Masukkan email akun Anda. Kami akan mengirimkan 6 digit kode OTP untuk verifikasi.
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
    <form action="{{ route('password.email') }}" method="POST" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-2">Alamat Email Terdaftar</label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                    <i class="fa-regular fa-envelope text-sm"></i>
                </div>
                <input type="email"
                       name="email"
                       id="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       placeholder="nama@email.com"
                       class="w-full pl-11 pr-4 py-3 text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 placeholder-slate-400 transition-all">
            </div>
            <span class="text-[11px] text-slate-400 block mt-1.5">Pastikan email aktif dan dapat menerima pesan masuk</span>
        </div>

        <div class="pt-1">
            <button type="submit" class="w-full py-3.5 px-5 rounded-2xl blue-btn active:scale-[0.99] text-white text-sm font-bold transition-all flex items-center justify-center gap-2.5 cursor-pointer">
                <span>Kirim Kode OTP</span>
                <i class="fa-solid fa-paper-plane text-xs"></i>
            </button>
        </div>
    </form>

    <div class="mt-8 pt-6 border-t border-slate-100 text-center">
        <a href="{{ route('warga.login') }}" class="inline-flex items-center gap-2 text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">
            <i class="fa-solid fa-arrow-left text-[11px]"></i>
            <span>Kembali ke Halaman Masuk</span>
        </a>
    </div>
@endsection
