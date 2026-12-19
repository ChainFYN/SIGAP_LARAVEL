<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Validasi extends Model
{
    public const STATUS_VALID = 'VALID';

    public const STATUS_TIDAK_VALID = 'TIDAK_VALID';

    protected $table = 'validasi';

    protected $primaryKey = 'id_validasi';

    protected $fillable = ['id_laporan', 'id_pengguna', 'status_valid', 'catatan'];

    public function laporan()
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
