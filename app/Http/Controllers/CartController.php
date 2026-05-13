<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\CartItem;

class CartController extends Controller
{
    // ambil cart user
    public function index()
    {
        $cart = Cart::firstOrCreate([
            'user_id' => 1 // sementara hardcode
        ]);

        return Cart::with('items.product')->find($cart->id);
    }

    // tambah item
    public function add(Request $request)
    {
        $cart = Cart::firstOrCreate([
            'user_id' => 1
        ]);

        $item = CartItem::where('cart_id', $cart->id)
            ->where('product_id', $request->product_id)
            ->first();

        if ($item) {
            $item->increment('quantity');
        } else {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $request->product_id,
                'quantity' => 1
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Product added to cart'
        ]);
    }

    // update qty
    public function update(Request $request, $id)
    {
        $item = CartItem::find($id);

        if (!$item) return response()->json(['error' => 'not found'], 404);

        $item->update([
            'quantity' => $request->quantity
        ]);

        return response()->json(['message' => 'updated']);
    }

    // hapus item
    public function delete($id)
    {
        CartItem::destroy($id);

        return response()->json(['message' => 'deleted']);
    }
}
