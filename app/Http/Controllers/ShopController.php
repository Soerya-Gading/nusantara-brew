<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CoffeeShop;
use App\Models\Menu;
use App\Services\OrderWorkflowService;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function __construct(
        protected OrderWorkflowService $workflowService
    ) {}

    /**
     * GET /
     * Menampilkan daftar kedai aktif dengan pencarian opsional.
     */
    public function index(Request $request)
    {
        $query = trim((string) $request->input('q', ''));

        $shopsQuery = CoffeeShop::where('status', 'active')->orderBy('name');

        if ($query !== '') {
            $shopsQuery->where(function ($q) use ($query) {
                $q->whereLike('name', "%{$query}%")
                    ->orWhereLike('description', "%{$query}%")
                    ->orWhereLike('address', "%{$query}%");
            });
        }

        $shops = $shopsQuery->get();

        return view('home', compact('shops', 'query'));
    }

    /**
     * GET /toko/{slug}
     * Menampilkan detail kedai beserta daftar menu yang dikelompokkan per kategori.
     */
    public function show(string $slug)
    {
        $shop = CoffeeShop::where('slug', $slug)->where('status', 'active')->first();

        if (! $shop) {
            abort(404, 'Kedai kopi tidak ditemukan atau sedang tidak aktif.');
        }

        $this->workflowService->expireUnpaidOrders($shop->id);

        $categories = Category::where('coffee_shop_id', $shop->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->keyBy('id');

        // Menu dari kategori nonaktif tidak bisa dipesan, jadi tidak ditampilkan
        $groupedMenus = Menu::where('coffee_shop_id', $shop->id)
            ->where('is_active', true)
            ->whereIn('category_id', $categories->keys())
            ->orderBy('id')
            ->get()
            ->groupBy('category_id');

        return view('shops.show', compact('shop', 'groupedMenus', 'categories'));
    }
}
