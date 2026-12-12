<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Isi logo demo untuk kedai bawaan yang sudah ada di database sebelum
     * fitur logo kedai ditampilkan. Kedai yang sudah punya logo tidak diubah.
     */
    private array $demoLogos = [
        'kopi-lembur-bandung' => 'assets/img/shops/kopi-lembur.svg',
        'tanah-kopi-nusantara' => 'assets/img/shops/tanah-kopi.svg',
        'gubug-kopi-lawang' => 'assets/img/shops/gubug-kopi.svg',
        'gayo-co-coffee-house' => 'assets/img/shops/gayo-co.svg',
    ];

    public function up(): void
    {
        foreach ($this->demoLogos as $slug => $path) {
            DB::table('coffee_shops')
                ->where('slug', $slug)
                ->where(function ($query) {
                    $query->whereNull('logo_path')->orWhere('logo_path', '');
                })
                ->update(['logo_path' => $path, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('coffee_shops')
            ->whereIn('logo_path', array_values($this->demoLogos))
            ->update(['logo_path' => null, 'updated_at' => now()]);
    }
};
