<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use App\Jobs\SendOrderEmailJob;
use App\Jobs\GenerateInvoiceJob;
use App\Mail\OrderEmail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
 public function checkout(Request $request)
{
    $request->validate([
        'user_id' => 'required|exists:users,id',
        'items' => 'required|array|min:1',
        'items.*.product_id' => 'required|exists:products,id',
        'items.*.quantity' => 'required|integer|min:1',
    ]);

    DB::transaction(function () use ($request) {

        $order = Order::create([
            'user_id' => $request->user_id,
            'total_price' => 0,
            'status' => 'pending'
        ]);

        $productIds = collect($request->items)->pluck('product_id');

        $products = Product::whereIn('id', $productIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $total = 0;
        $orderItems = [];

        foreach ($request->items as $item) {

            $product = $products[$item['product_id']];

            if ($product->quantity < $item['quantity']) {
                throw new \Exception('Out of stock');
            }

            $product->decrement('quantity', $item['quantity']);

            $orderItems[] = [
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $item['quantity'],
                'price' => $product->price,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $total += $product->price * $item['quantity'];
        }

        OrderItem::insert($orderItems);

        $order->update([
            'total_price' => $total
        ]);

        SendOrderEmailJob::dispatch($order)->afterCommit();
        GenerateInvoiceJob::dispatch($order)->afterCommit();
    });

    return response()->json([
        'message' => 'Order Created'
    ]);
}
    public function checkoutNot(Request $request)
    {
        DB::transaction(function () use ($request) {

            $order = Order::create([
                'user_id' => $request->user_id,
                'total_price' => 0,
                'status' => 'pending'
            ]);

            $total = 0;

            foreach ($request->items as $item) {

                $product = Product::where('id', $item['product_id'])
                    ->lockForUpdate()
                    ->first();

                if ($product->quantity < $item['quantity']) {
                    throw new \Exception('Out of stock');
                }

                $product->quantity -= $item['quantity'];
                $product->save();

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $product->price
                ]);

                $total += $product->price * $item['quantity'];
            }

            $order->update([
                'total_price' => $total
            ]);

            Mail::to("lithqabalan@gmail.com")->send(new OrderEmail($order));
            $pdf = Pdf::LoadView('invoice', ['order' => $order]);
            sleep(2);
            $pdf->save(storage_path('app/invoices/invoice_' . $order->id . '.pdf'));
        });
        return response()->json(['message' => 'Order Created']);
    }
    public function jrd(){
         $orders = Order::with('orderItems')
            ->get();

        foreach ($orders as $order) {

            $total = $order->orderItems->sum(function ($item) {
                return $item->price * $item->quantity;
            });

            $order->update([
                'total_price' => $total
            ]);

                  
        }
      return response()->json(['message' => 'Done']);   

    }

}
