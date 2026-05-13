<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderCharacter;
use App\Models\OrderCharacterImages;
use App\Models\Product;
use App\Models\BackgroundOption;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use App\Models\AppSetting;
use App\Models\CartItem;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        if (!$request->user()) {
            return response()->json([
                'error' => 'Unauthorized'
            ], 401);
        }

        

        DB::beginTransaction();

        try {
            // ================== SLOT VALIDATION ==================
            $setting = AppSetting::lockForUpdate()->first();

            if (!$setting) {
                throw new \Exception('Slot belum diatur');
            }

            if ($setting->remaining_slots < $totalCharacter) {
                throw new \Exception('Slot habis');
            }

            // 1. ambil product (pakai product_id)
            $product = Product::where('product_id', $request->product_id)->first();

            if (!$product) {
                return response()->json([
                    'error' => 'Product tidak ditemukan'
                ], 404);
            }

            // 2. VALIDASI CHARACTER
            $requiredCharacter = $product->character_required;
            $quantity = $request->quantity ?? 1;
            $totalCharacter = $requiredCharacter * $quantity;

            if (count($request->characters) !== $totalCharacter) {
                return response()->json([
                    'error' => 'Jumlah character tidak sesuai'
                ], 400);
            }

            // 3. HITUNG TOTAL
            $total = 0;

            // base price
            $total += $product->price * $quantity;

            // 4. SIMPAN ORDER
            $order = Order::create([
                'user_id' => $request->user()->id,
                'customer_name' => $request->name,
                'customer_email' => $request->email,
                'product_id' => $request->product_id,
                'total_price' => 0,
                'status' => 'wip'
            ]);

            // 🔥 4.5 BUAT PAYMENT
            $payment = Payment::create([
                'order_id' => $order->order_id,
                'payment_method' => $request->payment_method, // dari frontend
                'amount' => 0, // nanti update
                'payment_status' => 'pending'
            ]);
            $order->update([
                'payment_id' => $payment->id,
                'status' => 'done'
            ]);

            // 5. LOOP CHARACTER
            foreach ($request->characters as $index => $char) {

                // 🔥 ambil background dari DB
                $bg = null;
                $bgPrice = 0;

                if (!empty($char['background_id'])) {
                    $bg = BackgroundOption::find($char['background_id']);
                    $bgPrice = $bg ? $bg->price : 0;
                }

                // 🔥 tambah ke total
                $total += $bgPrice;
                $total += $char['extra_price'] ?? 0;

                // 6. SIMPAN CHARACTER
                $character = OrderCharacter::create([
                    'order_id' => $order->order_id,
                    'character_category' => $char['category'],
                    'character_detail' => $char['detail'],
                    'background_id' => $char['background_id'] ?? null,
                    'background_detail' => $char['background_detail'] ?? '',
                    'extra_price' => $char['extra_price'] ?? 0,
                ]);

                // 7. SIMPAN IMAGE
                if ($request->hasFile("characters.$index.images")) {

                    foreach ($request->file("characters.$index.images") as $file) {

                        $path = $file->store('characters', 'public');

                        OrderCharacterImages::create([
                            'character_id' => $character->character_id,
                            'image_url' => '/storage/' . $path
                        ]);
                    }
                }
            }

            // 8. UPDATE TOTAL
            $order->update([
                'total_price' => $total
            ]);
            $payment->update([
                'amount' => $total
            ]);

            // 9. KURANGI SLOT
            $setting->decrement('remaining_slots', $totalCharacter);

            if ($request->filled('cart_item_id')) {
                CartItem::where('id', $request->cart_item_id)->delete();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order created',
                'order_id' => $order->order_id,
                'payment_id' => $payment->id,
                'total_price' => $total
            ]);
            

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'error' => 'Order gagal',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function index()
    {
        return Order::with('characters.images')->get();
    }

    public function show($id)
    {
        $order = Order::with([
            'product',
            'characters' => function ($q) {
                $q->with('background', 'images');
            },
            'payment'
        ])->where('order_id', $id)->first();

        if (!$order) {
            return response()->json(['error' => 'Order tidak ditemukan'], 404);
        }

        return response()->json($order);
    }
    public function myOrders(Request $request)
    {
        return Order::with([
            'product',
            'characters' => function ($q) {
                $q->with('background', 'images');
            },
            'payment'
        ])
        ->where('user_id', $request->user()->id)
        ->orderByDesc('order_id')
        ->get();
    }
}