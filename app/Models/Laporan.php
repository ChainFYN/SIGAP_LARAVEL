<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Laporan extends Model
{
    public const STATUS_MENUNGGU = 1;

    public const STATUS_DIPROSES = 2;

    public const STATUS_SELESAI = 3;

    public const STATUS_DITOLAK = 4;

    public const BAST_MENUNGGU = 'MENUNGGU_VERIFIKASI';

    public const BAST_DIVERIFIKASI = 'DIVERIFIKASI';

    public const BAST_DITOLAK = 'DITOLAK';

    public const BAHAYA_TINGGI = 'Bahaya Tinggi';

    public const BAHAYA_SEDANG = 'Sedang';

    protected $table = 'laporan';

    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'id_pengguna',
        'id_jalan',
        'id_kategori',
        'id_status',
        'deskripsi',
        'latitude',
        'longitude',
        'url_foto',
        'tingkat_bahaya',
        'status_bast',
        'catatan_bast',
        'tgl_verifikasi_bast',
        'id_tim',
        'no_bast',
        'url_pdf_bast',
    ];

    /**
     * Atribut dinamis (accessor) yang otomatis disertakan saat model di-convert ke Array/JSON (API).
     */
    protected $appends = [
        'kode_tiket',
        'foto_url',
        'time_ago',
        'status_badge',
        'tingkat_bahaya_badge',
    ];

    /* =========================================================================
     * ACCESSORS
     * ========================================================================= */

    /**
     * Accessor untuk kode tiket rapi (contoh: LP-2026-0012).
     */
    protected function kodeTiket(): Attribute
    {
        return Attribute::make(
            get: function () {
                $year = $this->created_at ? $this->created_at->format('Y') : date('Y');

                return 'LP-'.$year.'-'.str_pad($this->id_laporan, 4, '0', STR_PAD_LEFT);
            }
        );
    }

    /**
     * Accessor untuk URL foto lengkap (full URL) agar siap dipakai oleh Flutter Image.network().
     */
    protected function fotoUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (! $this->url_foto) {
                    return null;
                }
                // Jika sudah berupa URL lengkap (http/https)
                if (str_starts_with($this->url_foto, 'http://') || str_starts_with($this->url_foto, 'https://')) {
                    return $this->url_foto;
                }
                $cleanPath = ltrim($this->url_foto, '/');
                if (str_starts_with($cleanPath, 'storage/')) {
                    return asset($cleanPath);
                }

                return asset('storage/'.$cleanPath);
            }
        );
    }

    /**
     * Accessor waktu relatif manusia (contoh: '2 jam yang lalu').
     */
    protected function timeAgo(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->created_at ? $this->created_at->diffForHumans() : 'baru saja'
        );
    }

    /**
     * Accessor kelas badge warna Tailwind untuk status laporan.
     */
    protected function statusBadge(): Attribute
    {
        return Attribute::make(
            get: function () {
                return match ((int) $this->id_status) {
                    self::STATUS_MENUNGGU => 'bg-amber-50 text-amber-700 border-amber-200',
                    self::STATUS_DIPROSES => 'bg-blue-50 text-blue-700 border-blue-200',
                    self::STATUS_SELESAI => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    self::STATUS_DITOLAK => 'bg-rose-50 text-rose-700 border-rose-200',
                    default => 'bg-slate-50 text-slate-700 border-slate-200',
                };
            }
        );
    }

    /**
     * Accessor kelas badge warna Tailwind untuk tingkat bahaya.
     */
    protected function tingkatBahayaBadge(): Attribute
    {
        return Attribute::make(
            get: function () {
                return match (strtolower($this->tingkat_bahaya ?? '')) {
                    'tinggi', 'berat', 'bahaya tinggi' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'sedang' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'rendah', 'ringan' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    default => 'bg-slate-50 text-slate-700 border-slate-200',
                };
            }
        );
    }

    /* =========================================================================
     * RELATIONSHIPS
     * ========================================================================= */

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function jalan()
    {
        return $this->belongsTo(Jalan::class, 'id_jalan', 'id_jalan');
    }

    public function kategori()
    {
        return $this->belongsTo(KategoriKerusakan::class, 'id_kategori', 'id_kategori');
    }

    public function status()
    {
        return $this->belongsTo(StatusLaporan::class, 'id_status', 'id_status');
    }

    public function validasi()
    {
        return $this->hasOne(Validasi::class, 'id_laporan', 'id_laporan');
    }

    public function logProses()
    {
        return $this->hasMany(LogProses::class, 'id_laporan', 'id_laporan');
    }

    public function timLapangan()
    {
        return $this->belongsTo(TimLapangan::class, 'id_tim', 'id_tim');
    }

    /* =========================================================================
     * SCOPES & QUERY HELPERS
     * ========================================================================= */

    /**
     * Filter laporan berdasarkan tanggal dibuat (created_at).
     */
    public function scopeCreatedWithinTimeFilter(Builder $query, string $timeFilter): Builder
    {
        return match ($timeFilter) {
            'hari_ini', 'today' => $query->whereDate('created_at', now()->today()),
            'kemarin', 'yesterday' => $query->whereDate('created_at', now()->subDay()->toDateString()),
            '1_minggu', 'minggu_ini', 'week' => $query->where('created_at', '>=', now()->subDays(7)->startOfDay()),
            '1_bulan', 'bulan_ini', 'month' => $query->where('created_at', '>=', now()->subDays(30)->startOfDay()),
            default => $query,
        };
    }

    /**
     * Filter laporan berdasarkan aktivitas terbaru (updated_at atau created_at).
     */
    public function scopeActivityWithinTimeFilter(Builder $query, string $timeFilter): Builder
    {
        return match ($timeFilter) {
            'hari_ini', 'today' => $query->where(function (Builder $q): void {
                $q->whereDate('updated_at', now()->today())
                    ->orWhereDate('created_at', now()->today());
            }),
            'kemarin', 'yesterday' => $query->where(function (Builder $q): void {
                $q->whereDate('updated_at', now()->subDay()->toDateString())
                    ->orWhereDate('created_at', now()->subDay()->toDateString());
            }),
            '1_minggu', 'minggu_ini', 'week' => $query->where(function (Builder $q): void {
                $q->where('updated_at', '>=', now()->subDays(7)->startOfDay())
                    ->orWhere('created_at', '>=', now()->subDays(7)->startOfDay());
            }),
            '1_bulan', 'bulan_ini', 'month' => $query->where(function (Builder $q): void {
                $q->where('updated_at', '>=', now()->subDays(30)->startOfDay())
                    ->orWhere('created_at', '>=', now()->subDays(30)->startOfDay());
            }),
            default => $query,
        };
    }

    /**
     * Urutkan laporan berdasarkan tingkat urgensi kerusakan lalu waktu dibuat terbaru.
     */
    public function scopeOrderByUrgency(Builder $query): Builder
    {
        return $query->orderByRaw('CASE
                WHEN tingkat_bahaya = ? THEN 1
                WHEN tingkat_bahaya = ? THEN 2
                ELSE 3
            END', [self::BAHAYA_TINGGI, self::BAHAYA_SEDANG])
            ->orderBy('created_at', 'desc');
    }

    /**
     * Mengubah kode filter waktu menjadi label yang mudah dibaca.
     */
    public static function timeFilterLabel(string $timeFilter): string
    {
        return match ($timeFilter) {
            'hari_ini', 'today' => 'Hari Ini',
            'kemarin', 'yesterday' => 'Kemarin',
            '1_minggu', 'minggu_ini', 'week' => '1 Minggu Terakhir',
            '1_bulan', 'bulan_ini', 'month' => 'Sebulan Terakhir',
            default => 'Semua Waktu',
        };
    }
}
