<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer.name' => 'required|string|max:100',
            'customer.email' => 'required|email|max:255',
            'customer.phone' => 'required|string|max:20',
            'customer.postalCode' => 'required|string|max:10',
            'customer.prefecture' => 'required|string|max:20',
            'customer.city' => 'required|string|max:100',
            'customer.address' => 'required|string|max:255',
            'customer.building' => 'nullable|string|max:255',
            'customer.notes' => 'nullable|string|max:1000',
            'payment.method' => 'required|in:credit,bank,cod',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.name' => 'required|string',
            'items.*.size' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|string',
            'amounts.subtotal' => 'required|integer|min:0',
            'amounts.shipping' => 'required|integer|min:0',
            'amounts.total' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        
        try {
            // 注文作成
            $order = Order::create([
                'customer_name' => $request->customer['name'],
                'customer_email' => $request->customer['email'],
                'customer_phone' => $request->customer['phone'],
                'postal_code' => $request->customer['postalCode'],
                'prefecture' => $request->customer['prefecture'],
                'city' => $request->customer['city'],
                'address' => $request->customer['address'],
                'building' => $request->customer['building'] ?? null,
                'delivery_notes' => $request->customer['notes'] ?? null,
                'payment_method' => $request->payment['method'],
                'subtotal' => $request->amounts['subtotal'],
                'shipping_fee' => $request->amounts['shipping'],
                'total_amount' => $request->amounts['total'],
            ]);

            // 注文明細作成
            foreach ($request->items as $item) {
                $unitPrice = (int) preg_replace('/[^\d]/', '', $item['price']);
                
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['id'],
                    'product_name' => $item['name'],
                    'size' => $item['size'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $unitPrice * $item['quantity'],
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'ご注文ありがとうございました！',
                'data' => [
                    'order_id' => $order->id,
                    'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => '注文処理中にエラーが発生しました'
            ], 500);
        }
    }
}