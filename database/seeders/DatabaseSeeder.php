<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CoffeeShop;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (User::query()->exists()) {
            $this->command?->info('Data awal sudah ada, seeding dilewati.');

            return;
        }

        $demoPassword = config('app.demo_password');

        if (blank($demoPassword) && app()->isProduction()) {
            throw new RuntimeException('Isi DEMO_PASSWORD sebelum menjalankan seeder di production.');
        }

        $password = Hash::make($demoPassword ?: '12345678');

        // 1. Users
        // Tiga akun admin utama (password lokal: 12345678, atau DEMO_PASSWORD)
        foreach ([
            ['name' => 'Putra', 'email' => 'putra@gmail.com', 'phone' => '081234567890'],
            ['name' => 'Gading', 'email' => 'gading@gmail.com', 'phone' => '081234567891'],
            ['name' => 'Rara', 'email' => 'rara@gmail.com', 'phone' => '081234567892'],
        ] as $adminData) {
            User::create([
                'name' => $adminData['name'],
                'email' => $adminData['email'],
                'password' => $password,
                'phone' => $adminData['phone'],
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]);
        }

        // Admin demo (password lokal: password, atau DEMO_PASSWORD)
        User::create([
            'name' => 'Admin Nusantara Brew',
            'email' => 'admin@nusantarabrew.test',
            'password' => Hash::make($demoPassword ?: 'password'),
            'phone' => '081234567893',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        // Akun pemilik kedai memakai domain @google.com.
        $ownerHendra = User::create([
            'name' => 'Hendra Wijaya',
            'email' => 'hendra@google.com',
            'password' => $password,
            'phone' => '08123456781',
            'role' => User::ROLE_OWNER,
            'is_active' => true,
        ]);

        $ownerMaya = User::create([
            'name' => 'Maya Lestari',
            'email' => 'maya@google.com',
            'password' => $password,
            'phone' => '08123456782',
            'role' => User::ROLE_OWNER,
            'is_active' => true,
        ]);

        // 2. Coffee Shops
        $shop1 = CoffeeShop::create([
            'owner_user_id' => $ownerHendra->id,
            'name' => 'Kopi Lembur Bandung',
            'slug' => 'kopi-lembur-bandung',
            'address' => 'Jl. Braga No. 42, Bandung',
            'description' => 'Kedai kopi bergaya industrial di jantung Braga. Andalannya single origin Flores dan cold brew tradisional yang diseduh sejak dini hari.',
            'phone' => '022-4201234',
            'opening_hours_text' => 'Setiap hari, 07.00–22.00',
            'logo_path' => 'assets/img/shops/kopi-lembur.svg',
            'status' => 'active',
            'is_accepting_orders' => true,
        ]);

        $shop2 = CoffeeShop::create([
            'owner_user_id' => $ownerMaya->id,
            'name' => 'Tanah Kopi Nusantara',
            'slug' => 'tanah-kopi-nusantara',
            'address' => 'Jl. Dago Pojok No. 8, Bandung',
            'description' => 'Menyajikan biji kopi pilihan dari berbagai daerah Indonesia — Gayo, Toraja, Wamena — dengan metode seduh pour-over dan aeropress.',
            'phone' => '022-2505678',
            'opening_hours_text' => 'Setiap hari, 08.00–21.00',
            'logo_path' => 'assets/img/shops/tanah-kopi.svg',
            'status' => 'active',
            'is_accepting_orders' => true,
        ]);

        $shop3 = CoffeeShop::create([
            'owner_user_id' => $ownerHendra->id,
            'name' => 'Gubug Kopi Lawang',
            'slug' => 'gubug-kopi-lawang',
            'address' => 'Jl. Cipaganti No. 17, Bandung',
            'description' => 'Kedai kecil dengan kursi kayu dan konsep warung. Terkenal dengan kopi susu aren dan cemilan lokal buatan dapur sendiri.',
            'phone' => '022-2039988',
            'opening_hours_text' => 'Setiap hari, 09.00–22.00',
            'logo_path' => 'assets/img/shops/gubug-kopi.svg',
            'status' => 'inactive',
            'is_accepting_orders' => false,
        ]);

        $shop4 = CoffeeShop::create([
            'owner_user_id' => $ownerMaya->id,
            'name' => 'Gayo & Co Coffee House',
            'slug' => 'gayo-co-coffee-house',
            'address' => 'Jl. Cihampelas No. 118, Bandung',
            'description' => 'Spesialis kopi Aceh Gayo premium dengan pemanggangan biji sendiri.',
            'phone' => '022-2045566',
            'opening_hours_text' => 'Setiap hari, 08.00–22.00',
            'logo_path' => 'assets/img/shops/gayo-co.svg',
            'status' => 'pending',
            'is_accepting_orders' => false,
        ]);

        // 3. Categories & Menus - Shop 1 (Kopi Lembur Bandung)
        $cat1_1 = Category::create([
            'coffee_shop_id' => $shop1->id,
            'name' => 'Minuman Kopi',
            'description' => 'Espresso based, manual brew, dan minuman dingin.',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $cat1_2 = Category::create([
            'coffee_shop_id' => $shop1->id,
            'name' => 'Makanan & Camilan',
            'description' => 'Pendamping minum, dipanggang setiap pagi.',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $cat1_3 = Category::create([
            'coffee_shop_id' => $shop1->id,
            'name' => 'Musiman',
            'description' => 'Menu terbatas yang berganti tiap bulan.',
            'sort_order' => 3,
            'is_active' => false,
        ]);

        $menuColdBrew = Menu::create([
            'coffee_shop_id' => $shop1->id,
            'category_id' => $cat1_1->id,
            'name' => 'Cold Brew Flores',
            'description' => 'Diseduh 18 jam dari biji single origin Flores, disajikan dingin tanpa gula.',
            'price' => 35000,
            'stock' => 10,
            'image_path' => 'assets/img/menus/cold-brew.svg',
            'is_active' => true,
            'is_available' => true,
        ]);

        $menuEspresso = Menu::create([
            'coffee_shop_id' => $shop1->id,
            'category_id' => $cat1_1->id,
            'name' => 'Espresso Sore',
            'description' => 'Double shot espresso dari blend Toraja–Aceh, body tebal dengan aftertaste dark chocolate.',
            'price' => 28000,
            'stock' => 8,
            'image_path' => 'assets/img/menus/espresso.svg',
            'is_active' => true,
            'is_available' => true,
        ]);

        $menuLatte = Menu::create([
            'coffee_shop_id' => $shop1->id,
            'category_id' => $cat1_1->id,
            'name' => 'Latte Aren',
            'description' => 'Espresso dengan susu segar dan gula aren cair, tanpa pewarna atau sirup tambahan.',
            'price' => 38000,
            'stock' => 0,
            'image_path' => 'assets/img/menus/latte-aren.svg',
            'is_active' => true,
            'is_available' => false,
        ]);

        $menuCroissant = Menu::create([
            'coffee_shop_id' => $shop1->id,
            'category_id' => $cat1_2->id,
            'name' => 'Croissant Mentega',
            'description' => 'Croissant berlapis renyah dengan isian mentega pilihan, dipanggang segar setiap pagi.',
            'price' => 22000,
            'stock' => 5,
            'image_path' => 'assets/img/menus/croissant.svg',
            'is_active' => true,
            'is_available' => true,
        ]);

        $menuLapis = Menu::create([
            'coffee_shop_id' => $shop1->id,
            'category_id' => $cat1_2->id,
            'name' => 'Kue Lapis Singkong',
            'description' => 'Kue tradisional lapis singkong kukus, manis legit khas rumahan.',
            'price' => 15000,
            'stock' => 3,
            'image_path' => 'assets/img/menus/kue-lapis.svg',
            'is_active' => true,
            'is_available' => true,
        ]);

        // Categories & Menus - Shop 2 (Tanah Kopi Nusantara)
        $cat2_1 = Category::create([
            'coffee_shop_id' => $shop2->id,
            'name' => 'Kopi Tuang',
            'description' => 'Pour-over V60, aeropress, dan seduh tubruk tradisional.',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $cat2_2 = Category::create([
            'coffee_shop_id' => $shop2->id,
            'name' => 'Makanan & Camilan',
            'description' => 'Cemilan hangat khas nusantara.',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        Menu::create([
            'coffee_shop_id' => $shop2->id,
            'category_id' => $cat2_1->id,
            'name' => 'Pour-Over Gayo',
            'description' => 'Kopi Gayo Aceh diseduh pour-over V60, bright dan floral dengan nuansa jeruk lemon.',
            'price' => 40000,
            'stock' => 7,
            'image_path' => 'assets/img/menus/pour-over.svg',
            'is_active' => true,
            'is_available' => true,
        ]);

        Menu::create([
            'coffee_shop_id' => $shop2->id,
            'category_id' => $cat2_1->id,
            'name' => 'Aeropress Wamena',
            'description' => 'Kopi Wamena Papua diseduh aeropress, clean cup dengan rasa buah tropis yang khas.',
            'price' => 42000,
            'stock' => 4,
            'image_path' => 'assets/img/menus/aeropress.svg',
            'is_active' => true,
            'is_available' => true,
        ]);

        Menu::create([
            'coffee_shop_id' => $shop2->id,
            'category_id' => $cat2_1->id,
            'name' => 'Tubruk Toraja',
            'description' => 'Kopi tubruk gaya Toraja, earthy dan bold. Disajikan dalam cangkir tanah liat.',
            'price' => 25000,
            'stock' => 6,
            'image_path' => 'assets/img/menus/espresso.svg',
            'is_active' => true,
            'is_available' => true,
        ]);

        Menu::create([
            'coffee_shop_id' => $shop2->id,
            'category_id' => $cat2_2->id,
            'name' => 'Pisang Goreng Rempah',
            'description' => 'Pisang kepok goreng berbalut remah rempah kayu manis dan cengkih.',
            'price' => 18000,
            'stock' => 0,
            'image_path' => 'assets/img/menus/snack-nusantara.svg',
            'is_active' => true,
            'is_available' => false,
        ]);

        Menu::create([
            'coffee_shop_id' => $shop2->id,
            'category_id' => $cat2_2->id,
            'name' => 'Martabak Mini Cokelat',
            'description' => 'Martabak terang bulan mini isi cokelat dan kacang, porsi camilan.',
            'price' => 20000,
            'stock' => 9,
            'image_path' => 'assets/img/menus/snack-nusantara.svg',
            'is_active' => true,
            'is_available' => true,
        ]);

    }
}
