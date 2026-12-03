<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
// use App\Models\Desa;
// use App\Models\Kecamatan;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class WargaAuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.warga.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required',
            'password' => 'required',
        ], [
            'login.required' => 'NIK atau Email wajib diisi.',
        ]);

        $loginValue = $request->login;

        if (preg_match('/^\d{16}$/', $loginValue)) {
            $user = Pengguna::where('nik', $loginValue)->first();
        } else {
            $user = Pengguna::where('email', $loginValue)->first();
        }

        if ($user && Hash::check($request->password, $user->password)) {
            // Bersihkan residu session peran lain & cegah session fixation
            Session::forget(['warga_id', 'warga_name', 'pupr_id', 'pupr_name', 'kecamatan_id', 'kecamatan_name']);
            $request->session()->regenerate();

            if ($user->id_peran == 1) {
                Session::put('warga_id', $user->id_pengguna);
                Session::put('warga_name', $user->nama_lengkap);

                return redirect()->route('warga.dashboard');
            } elseif ($user->id_peran == 3) {
                Session::put('pupr_id', $user->id_pengguna);
                Session::put('pupr_name', $user->nama_lengkap);

                return redirect()->route('pupr.dashboard');
            } elseif ($user->id_peran == 2) {
                Session::put('kecamatan_id', $user->id_pengguna);
                Session::put('kecamatan_name', $user->nama_lengkap);

                return redirect()->route('kecamatan.dashboard');
            } elseif ($user->id_peran == 5) {
                return back()->withErrors([
                    'login' => 'Akun Mandor / Tim Lapangan hanya digunakan untuk login di aplikasi mobile SIGAP.',
                ]);
            }

            return back()->withErrors(['login' => 'Role tidak sesuai dengan akun Anda.']);
        }

        return back()->withErrors(['login' => 'NIK/Email atau password salah.']);
    }

    public function showRegisterForm()
    {
        // $kecamatan = Kecamatan::all();
        // $desaGrouped = Desa::all()->groupBy('id_kecamatan');

        // return view('auth.warga.register', compact('kecamatan', 'desaGrouped'));
        return view('auth.warga.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'nik' => ['required', 'digits:16', 'unique:pengguna,nik'],
            'email' => ['required', 'email', 'unique:pengguna,email', 'max:100'],
            'password' => ['required', 'min:8', 'max:12', 'confirmed'],
            'nama_lengkap' => ['required', 'regex:/^[a-zA-Z\s]+$/', 'max:100'],
            'telepon' => ['required', 'digits_between:11,12'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar di sistem.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email yang dimasukkan tidak valid.',
            'email.unique' => 'Email sudah terdaftar di sistem.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
            'password.max' => 'Kata sandi tidak boleh lebih dari 12 karakter.',
            'password.confirmed' => 'Ulangi kata sandi tidak sama dengan kata sandi.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.regex' => 'Nama lengkap hanya boleh berisi huruf.',
            'telepon.required' => 'Nomor WhatsApp / telepon wajib diisi.',
            'telepon.digits_between' => 'Nomor telepon harus terdiri dari 11-12 digit angka.',
        ]);


        $telepon = str_starts_with($request->telepon, '0')
            ? $request->telepon
            : '0' . $request->telepon;

        $user = Pengguna::create([
            'nik' => $request->nik,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'nama_lengkap' => $request->nama_lengkap,
            'telepon' => $telepon,
            'id_peran' => 1,
            // 'id_desa' => $request->id_desa,
        ]);

        Session::put('warga_id', $user->id_pengguna);
        Session::put('warga_name', $user->nama_lengkap);

        return redirect()->route('warga.dashboard')->with('success', 'Akun berhasil dibuat!');
    }

    public function logout(Request $request)
    {
        try {
            Session::forget(['warga_id', 'warga_name', 'pupr_id', 'pupr_name', 'kecamatan_id', 'kecamatan_name']);
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('warga.login');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('warga.login')->with('error', 'Terjadi kesalahan saat keluar dari akun.');
        }
    }
}
