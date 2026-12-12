<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Isi foto demo untuk menu bawaan yang sudah terlanjur ada di database
     * sebelum fitur foto menu ditambahkan. Menu yang sudah punya foto
     * (termasuk hasil upload pemilik) tidak diubah.
     */
    private array $demoImages = [
        'Cold Brew Flores' => 'assets/img/menus/cold-brew.svg',
        'Espresso Sore' => 'assets/img/menus/espresso.svg',
        'Latte Aren' => 'assets/img/menus/latte-aren.svg',
        'Croissant Mentega' => 'assets/img/menus/croissant.svg',
        'Kue Lapis Singkong' => 'assets/img/menus/kue-lapis.svg',
        'Pour-Over Gayo' => 'assets/img/menus/pour-over.svg',
        'Aeropress Wamena' => 'assets/img/menus/aeropress.svg',
        'Tubruk Toraja' => 'assets/img/menus/espresso.svg',
        'Pisang Goreng Rempah' => 'assets/img/menus/snack-nusantara.svg',
        'Martabak Mini Cokelat' => 'assets/img/menus/snack-nusantara.svg',
        'Kopi Susu Aren Gubug' => 'assets/img/menus/latte-aren.svg',
        'Jahe Rempah Hangat' => 'assets/img/menus/espresso.svg',
        'Singkong Goreng Keju' => 'assets/img/menus/snack-nusantara.svg',
        'Bakwan Jagung' => 'assets/img/menus/snack-nusantara.svg',
    ];

    public function up(): void
    {
        foreach ($this->demoImages as $name => $path) {
            DB::table('menus')
                ->where('name', $name)
                ->where(function ($query) {
                    $query->whereNull('image_path')->orWhere('image_path', '');
                })
                ->update(['image_path' => $path, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('menus')
            ->whereIn('image_path', array_values($this->demoImages))
            ->update(['image_path' => null, 'updated_at' => now()]);
    }
};
