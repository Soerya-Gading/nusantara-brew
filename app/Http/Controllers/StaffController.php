<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CoffeeShop;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Services\OrderWorkflowService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class StaffController extends Controller
{
    public function __construct(
        protected OrderWorkflowService $workflowService,
        protected PaymentService $paymentService
    ) {}

    protected function getStaffShop(): CoffeeShop
    {
        $shop = auth()->user()?->currentShop();
        if (! $shop) {
            abort(403, 'Anda belum ditugaskan ke kedai kopi manapun.');
        }

        return $shop;
    }

    private function staffNav(): array
    {
        return [
            ['label' => 'Antrean pesanan', 'route' => 'staff.queue'],
            ['label' => 'Kasir', 'route' => 'staff.pos'],
            ['label' => 'Riwayat kedai', 'route' => 'staff.history'],
        ];
    }

    public function queue()
    {
        $shop = $this->getStaffShop();
        $user = auth()->user();

        $this->workflowService->expireUnpaidOrders($shop->id);

        $awaiting = Order::with('items')
            ->where('coffee_shop_id', $shop->id)
            ->where('status', Order::STATUS_PENDING_PAYMENT)
            ->oldest()
            ->get();

        $queued = Order::with('items')
            ->where('coffee_shop_id', $shop->id)
            ->where('status', Order::STATUS_QUEUED)
            ->oldest()
            ->get();

        $processing = Order::with('items')
            ->where('coffee_shop_id', $shop->id)
            ->where('status', Order::STATUS_PROCESSING)
            ->oldest()
            ->get();

        $ready = Order::with('items')
            ->where('coffee_shop_id', $shop->id)
            ->where('status', Order::STATUS_READY)
            ->oldest()
            ->get();

        $tabs = [
            'awaiting' => [
                'label' => 'Menunggu pembayaran',
                'orders' => $awaiting,
                'action' => 'Konfirmasi tunai',
                'empty' => 'Tidak ada pesanan menunggu pembayaran.',
            ],
            'queued' => [
                'label' => 'Baru',
                'orders' => $queued,
                'action' => 'Mulai dibuat',
                'empty' => 'Tidak ada pesanan baru.',
            ],
            'processing' => [
                'label' => 'Sedang dibuat',
                'orders' => $processing,
                'action' => 'Tandai siap',
                'empty' => 'Tidak ada pesanan yang sedang dibuat.',
            ],
            'ready' => [
                'label' => 'Siap',
                'orders' => $ready,
                'action' => 'Tandai selesai',
                'empty' => 'Belum ada pesanan siap diambil.',
            ],
        ];

        return view('staff.dashboard', [
            'shop' => (object) [
                'name' => $shop->name,
                'is_accepting_orders' => $shop->is_accepting_orders,
            ],
            'tabs' => $tabs,
            'account' => (object) [
                'name' => $user->name,
                'role_label' => $user->role_label,
            ],
            'nav' => $this->staffNav(),
        ]);
    }

    public function history()
    {
        $shop = $this->getStaffShop();
        $user = auth()->user();

        $orders = Order::with('items')
            ->where('coffee_shop_id', $shop->id)
            ->whereIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
            ->latest()
            ->take(30)
            ->get();

        return view('staff.history', [
            'shop' => (object) ['name' => $shop->name],
            'orders' => $orders,
            'account' => (object) [
                'name' => $user->name,
                'role_label' => $user->role_label,
            ],
            'nav' => $this->staffNav(),
        ]);
    }

    public function pos()
    {
        $shop = $this->getStaffShop();
        $user = auth()->user();

        $this->workflowService->expireUnpaidOrders($shop->id);

        $categories = Category::with(['menus' => function ($q) {
            $q->where('is_active', true);
        }])
            ->where('coffee_shop_id', $shop->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('staff.pos', [
            'shop' => (object) ['name' => $shop->name],
            'categories' => $categories,
            'account' => (object) [
                'name' => $user->name,
                'role_label' => $user->role_label,
            ],
            'nav' => $this->staffNav(),
        ]);
    }

    public function storePos(Request $request)
    {
        $shop = $this->getStaffShop();
        $staff = auth()->user();

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'fulfillment_type' => ['required', 'in:pickup,dine_in'],
            'table_label' => ['nullable', 'string', 'max:30'],
            'payment_method' => ['required', 'in:cash,qris_simulation'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'items.required' => 'Pilih minimal satu menu sebelum membuat pesanan.',
            'items.min' => 'Pilih minimal satu menu sebelum membuat pesanan.',
        ]);

        if ($validated['fulfillment_type'] === Order::FULFILLMENT_DINE_IN && empty(trim((string) ($validated['table_label'] ?? '')))) {
            return redirect()->back()->withInput()->withErrors([
                'table_label' => 'Nomor atau label meja wajib diisi untuk dine-in.',
            ]);
        }

        $this->workflowService->expireUnpaidOrders($shop->id);

        // Gabungkan item dengan menu_id sama agar penguncian dan pengurangan stok konsisten
        $groupedItems = [];
        foreach ($validated['items'] as $row) {
            $menuId = (int) $row['menu_id'];
            $qty = (int) $row['quantity'];
            $groupedItems[$menuId] = ($groupedItems[$menuId] ?? 0) + $qty;
        }

        try {
            $order = DB::transaction(function () use ($shop, $staff, $validated, $groupedItems) {
                $menuIds = array_keys($groupedItems);
                sort($menuIds);

                $menus = Menu::with('category')
                    ->whereIn('id', $menuIds)
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $totalAmount = 0;
                $itemsData = [];

                foreach ($groupedItems as $menuId => $qty) {
                    $menu = $menus->get($menuId);
                    if (! $menu || $menu->coffee_shop_id !== $shop->id) {
                        throw new UnprocessableEntityHttpException('Menu tidak ditemukan pada kedai ini.');
                    }
                    if (! $menu->is_active || ! $menu->is_available) {
                        throw new UnprocessableEntityHttpException("Menu '{$menu->name}' sedang tidak tersedia.");
                    }
                    if (! $menu->category || ! $menu->category->is_active) {
                        throw new UnprocessableEntityHttpException("Kategori menu '{$menu->name}' sedang dinonaktifkan.");
                    }
                    if ($menu->stock < $qty) {
                        throw new UnprocessableEntityHttpException("Stok menu '{$menu->name}' tidak mencukupi (tersisa {$menu->stock}).");
                    }

                    $lineTotal = $menu->price * $qty;
                    $totalAmount += $lineTotal;
                    $itemsData[] = [
                        'menu' => $menu,
                        'menu_id' => $menu->id,
                        'menu_name_snapshot' => $menu->name,
                        'unit_price' => $menu->price,
                        'quantity' => $qty,
                        'line_total' => $lineTotal,
                    ];
                }

                $datePrefix = 'NB-'.now()->format('Ymd').'-';
                do {
                    $orderCode = $datePrefix.strtoupper(Str::random(4));
                } while (Order::where('order_code', $orderCode)->exists());

                $isCash = $validated['payment_method'] === Order::METHOD_CASH;

                $order = Order::create([
                    'order_code' => $orderCode,
                    'user_id' => $staff->id,
                    'coffee_shop_id' => $shop->id,
                    // Pesanan kasir tidak punya keranjang; versi acak 63-bit menjaga
                    // UNIQUE(cart_id, cart_version) tanpa berebut nomor urut antar kasir
                    'cart_id' => 0,
                    'cart_version' => random_int(1, PHP_INT_MAX),
                    'shop_name_snapshot' => $shop->name,
                    'shop_address_snapshot' => $shop->address,
                    'customer_name_snapshot' => trim($validated['customer_name']),
                    'customer_phone_snapshot' => trim((string) ($validated['customer_phone'] ?? '')) ?: '-',
                    'fulfillment_type' => $validated['fulfillment_type'],
                    'table_label' => $validated['fulfillment_type'] === Order::FULFILLMENT_DINE_IN
                        ? trim((string) ($validated['table_label'] ?? ''))
                        : null,
                    'status' => $isCash ? Order::STATUS_QUEUED : Order::STATUS_PENDING_PAYMENT,
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => $isCash ? Order::PAYMENT_PAID : Order::PAYMENT_PENDING,
                    'total_amount' => $totalAmount,
                    'paid_at' => $isCash ? now() : null,
                    'paid_by_user_id' => $isCash ? $staff->id : null,
                    'expires_at' => $isCash ? null : now()->addMinutes(15),
                ]);

                foreach ($itemsData as $itemRow) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'menu_id' => $itemRow['menu_id'],
                        'menu_name_snapshot' => $itemRow['menu_name_snapshot'],
                        'unit_price' => $itemRow['unit_price'],
                        'quantity' => $itemRow['quantity'],
                        'line_total' => $itemRow['line_total'],
                    ]);

                    $itemRow['menu']->decrement('stock', $itemRow['quantity']);
                }

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'actor_user_id' => $staff->id,
                    'event' => 'pos_created',
                    'from_status' => null,
                    'to_status' => $order->status,
                    'from_payment_status' => null,
                    'to_payment_status' => $order->payment_status,
                    'reason' => "Pesanan kasir dibuat oleh {$staff->name}",
                    'created_at' => now(),
                ]);

                return $order;
            });

            return redirect()->route('orders.show', ['order_code' => $order->order_code])
                ->with('success', 'Pesanan kasir berhasil dibuat.');
        } catch (UnprocessableEntityHttpException $e) {
            return redirect()->back()->withInput()->withErrors(['pos' => $e->getMessage()]);
        }
    }
}
