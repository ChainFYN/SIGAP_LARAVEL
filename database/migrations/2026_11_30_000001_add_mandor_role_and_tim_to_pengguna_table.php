<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pengguna', 'id_tim')) {
            Schema::table('pengguna', function (Blueprint $table) {
                $table->unsignedBigInteger('id_tim')->nullable()->after('id_peran');
                $table->foreign('id_tim')
                    ->references('id_tim')
                    ->on('tim_lapangan')
                    ->nullOnDelete();
            });
        }

        if (DB::table('peran')->where('id_peran', 5)->doesntExist()) {
            DB::table('peran')->insert([
                'id_peran' => 5,
                'nama_peran' => 'Mandor',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengguna', 'id_tim')) {
            Schema::table('pengguna', function (Blueprint $table) {
                $table->dropForeign(['id_tim']);
                $table->dropColumn('id_tim');
            });
        }

        DB::table('peran')
            ->where('id_peran', 5)
            ->where('nama_peran', 'Mandor')
            ->delete();
    }
};
