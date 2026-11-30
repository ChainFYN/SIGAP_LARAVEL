@extends('auth.layouts.split')

@section('title', 'Pendaftaran Akun Warga - SIGAP | Kab. Jember')
@section('form_max_width', 'max-w-sm')

@section('content')
    {{-- Header --}}
    <div class="text-center mb-5">
        <h1 class="text-2xl xl:text-[26px] font-extrabold text-slate-900 tracking-tight">Registrasi Akun Warga</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">
            Daftarkan akun pelapor Anda untuk berpartisipasi dalam perbaikan infrastruktur jalan.
        </p>
    </div>

    {{-- Alert errors --}}
    @if ($errors->any())
        <div class="bg-red-50/90 border border-red-200/80 text-red-700 text-xs rounded-2xl p-4 mb-5 space-y-1">
            <div class="flex items-center gap-2 font-bold mb-1">
                <i class="fa-solid fa-circle-exclamation text-red-500"></i>
                <span>Terdapat kesalahan pengisian data loh rek:</span>
            </div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Registration Form --}}
    <form action="{{ route('warga.register') }}" method="POST" class="space-y-3.5">
        @csrf

        <!-- NIK -->
        <div>
            <label for="nik" class="block text-xs font-bold text-slate-700 mb-1.5">
                NIK (Nomor Induk Kependudukan) <span class="text-red-500">*</span>
            </label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                    <i class="fa-regular fa-id-card text-xs"></i>
                </div>
                <input type="text"
                       name="nik"
                       id="nik"
                       value="{{ old('nik') }}"
                       maxlength="16"
                       minlength="16"
                       required
                       placeholder="16 digit angka NIK"
                       oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                       class="w-full py-2.5 pl-10 pr-3.5 text-xs sm:text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 placeholder-slate-400 transition-all">
            </div>
            <span class="text-[10px] text-slate-400 block mt-1">Hanya angka, harus 16 digit sesuai KTP.</span>
        </div>

        <!-- Email -->
        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">
                Alamat Email <span class="text-red-500">*</span>
            </label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                    <i class="fa-regular fa-envelope text-xs"></i>
                </div>
                <input type="email"
                       name="email"
                       id="email"
                       value="{{ old('email') }}"
                       required
                       placeholder="nama@email.com"
                       class="w-full py-2.5 pl-10 pr-3.5 text-xs sm:text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 placeholder-slate-400 transition-all">
            </div>
        </div>

        <!-- Nama Lengkap -->
        <div>
            <label for="nama_lengkap" class="block text-xs font-bold text-slate-700 mb-1.5">
                Nama Lengkap (sesuai KTP) <span class="text-red-500">*</span>
            </label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                    <i class="fa-regular fa-user text-xs"></i>
                </div>
                <input type="text"
                       name="nama_lengkap"
                       id="nama_lengkap"
                       value="{{ old('nama_lengkap') }}"
                       maxlength="50"
                       required
                       placeholder="Nama Lengkap Anda"
                       oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')"
                       class="w-full py-2.5 pl-10 pr-3.5 text-xs sm:text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 placeholder-slate-400 transition-all">
            </div>
            <span class="text-[10px] text-slate-400 block mt-1">Hanya huruf dan spasi.</span>
        </div>

        <!-- Telepon -->
        <div>
            <label for="telepon" class="block text-xs font-bold text-slate-700 mb-1.5">
                Nomor WhatsApp / Telepon <span class="text-red-500">*</span>
            </label>
            <div class="flex group">
                <span class="inline-flex items-center px-3.5 rounded-l-2xl border border-r-0 border-slate-200/90 bg-slate-100 text-slate-600 text-xs font-bold">
                    +62
                </span>
                <input type="text"
                       name="telepon"
                       id="telepon"
                       value="{{ old('telepon') }}"
                       minlength="11"
                       maxlength="12"
                       required
                       placeholder="81234567890"
                       onkeypress="return event.charCode >= 48 && event.charCode <= 57"
                       class="w-full py-2.5 px-3.5 text-xs sm:text-sm rounded-r-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 placeholder-slate-400 transition-all">
            </div>
            <span class="text-[10px] text-slate-400 block mt-1">11-12 digit angka (tanpa 0 di depan).</span>
        </div>

        <!-- Kecamatan -->
        <div>
            <label for="id_kecamatan" class="block text-xs font-bold text-slate-700 mb-1.5">
                Kecamatan Domisili <span class="text-red-500">*</span>
            </label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                    <i class="fa-solid fa-location-dot text-xs"></i>
                </div>
                <select id="id_kecamatan" class="w-full appearance-none py-2.5 pl-10 pr-9 text-xs sm:text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 transition-all" required>
                    <option value="" disabled selected>Pilih Kecamatan</option>
                    @foreach($kecamatan as $k)
                        <option value="{{ $k->id_kecamatan }}">{{ $k->nama_kecamatan }}</option>
                    @endforeach
                </select>
                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-chevron-down text-[11px]"></i>
                </div>
            </div>
        </div>

        <!-- Desa -->
        <div>
            <label for="id_desa" class="block text-xs font-bold text-slate-700 mb-1.5">
                Kelurahan / Desa <span class="text-red-500">*</span>
            </label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                    <i class="fa-solid fa-map-pin text-xs"></i>
                </div>
                <select name="id_desa" id="id_desa" class="w-full appearance-none py-2.5 pl-10 pr-9 text-xs sm:text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 disabled:opacity-50 disabled:cursor-not-allowed transition-all" required disabled>
                    <option value="" disabled selected>Pilih Kecamatan terlebih dahulu</option>
                </select>
                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-chevron-down text-[11px]"></i>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <!-- Password -->
            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Kata Sandi <span class="text-red-500">*</span>
                </label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                        <i class="fa-solid fa-lock text-xs"></i>
                    </div>
                    <input type="password"
                           name="password"
                           id="password"
                           minlength="8"
                           maxlength="12"
                           required
                           placeholder="8 - 12 karakter"
                           class="w-full py-2.5 pl-9 pr-3 text-xs sm:text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 placeholder-slate-400 transition-all">
                </div>
            </div>

            <!-- Konfirmasi Password -->
            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Ulangi Kata Sandi <span class="text-red-500">*</span>
                </label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
                        <i class="fa-solid fa-lock text-xs"></i>
                    </div>
                    <input type="password"
                           name="password_confirmation"
                           id="password_confirmation"
                           minlength="8"
                           maxlength="12"
                           required
                           placeholder="Ketik ulang"
                           class="w-full py-2.5 pl-9 pr-3 text-xs sm:text-sm rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-600/15 focus:border-blue-600 text-slate-800 placeholder-slate-400 transition-all">
                </div>
            </div>
        </div>

        <div class="pt-2">
            <button type="submit" class="w-full py-3.5 px-5 rounded-2xl blue-btn active:scale-[0.99] text-white text-sm font-bold transition-all flex items-center justify-center gap-2.5 cursor-pointer">
                <i class="fa-solid fa-user-check text-white text-xs"></i>
                <span>Daftarkan Akun Pelapor Warga</span>
            </button>
        </div>
    </form>

    <div class="mt-5 pt-5 border-t border-slate-100 text-center">
        <p class="text-xs text-slate-500">
            Sudah memiliki akun warga?
            <a href="{{ route('warga.login') }}" class="font-bold text-blue-600 hover:text-blue-800 transition-colors ml-1">
                Masuk ke sini &rarr;
            </a>
        </p>
    </div>
@endsection

@push('scripts')
<script>
    const desaData = @json($desaGrouped);

    $('#id_kecamatan').on('change', function() {
        const idKec = $(this).val();
        const desaSelect = $('#id_desa');
        desaSelect.empty().append('<option value="" disabled selected>Pilih Kelurahan/Desa</option>');

        if (desaData[idKec]) {
            desaData[idKec].forEach(function(d) {
                desaSelect.append(`<option value="${d.id_desa}">${d.nama_desa}</option>`);
            });
            desaSelect.prop('disabled', false);
        } else {
            desaSelect.prop('disabled', true);
        }
    });
</script>
@endpush
