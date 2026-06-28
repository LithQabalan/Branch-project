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
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache ;
use Illuminate\Support\Facades\Log;

use Illuminate\Support\Str;


class OrderController extends Controller
{


public function checkout(Request $request)
{
    $request->validate([
        'user_id' => 'required|exists:users,id',
        'items' => 'requireثd|array|min:1',
        'items.*.product_id' => 'required|exists:products,id',
        'items.*.quantity' => 'required|integer|min:1'
    ]);
  


    $requestId = Str::uuid();
    $serverPort = request()->server('SERVER_PORT');
    
   
    $productIds = collect($request->items)->pluck('product_id')->sort()->implode('-');
    $lockKey = "checkout_lock_{$productIds}";
    

    Log::error("Request [{$requestId}] started on port {$serverPort}.");

    
    $lock = Cache::lock($lockKey, 10);
    

    return $lock->get(function () use ($request, $requestId, $serverPort) {
            Log::error("Request [{$requestId}] acquired lock on port {$serverPort}.");
        
        return DB::transaction(function () use ($request, $requestId, $serverPort) {
            
            // 3. قفل السطور في قاعدة البيانات لضمان عدم وجود Race Condition
            $productIds = collect($request->items)->pluck('product_id');
            $products = Product::whereIn('id', $productIds)
                ->lockForUpdate() 
                ->get()
                ->keyBy('id');

            $total = 0;
            $orderItems = [];

            foreach ($request->items as $item) {
                $product = $products->get($item['product_id']);

                if (!$product || $product->quantity < $item['quantity']) {
                    Log::error("Request [{$requestId}] failed: Product {$product->id} out of stock.");
                    return response()->json(['message' => 'Out of stock'], 400);
                }

                $product->decrement('quantity', $item['quantity']);

                $orderItems[] = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $product->price,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $total += $product->price * $item['quantity'];
            }

            $order = Order::create([
                'user_id' => $request->user_id,
                'total_price' => $total,
                'status' => 'completed'
            ]);
            throw new Exception('Simulated failure after order creation');

            foreach ($orderItems as &$item) {
                $item['order_id'] = $order->id;
            }

            OrderItem::insert($orderItems);

            
             
            SendOrderEmailJob::dispatch($order)->afterCommit();
            GenerateInvoiceJob::dispatch($order)->afterCommit();

            
           
            Cache::forget('best_selling_products');

            Log::error("Request [{$requestId}] completed successfully.");
            return response()->json(['message' => 'Order Created', 'request_id' => $requestId]);
        });
    }) ?: response()->json(['message' => 'System busy, please try again later'], 429);
}
    public function checkoutNot(Request $request)
    {
       

            $order = Order::create([
                'user_id' => $request->user_id,
                'total_price' => 0,
                'status' => 'pending'
            ]);
            try {
            // throw new Exception('Simulated failure after order creation');

            $total = 0;

            foreach ($request->items as $item) {

                $product = Product::where('id', $item['product_id'])
                    ->lockForUpdate()
                    ->first();

                if ($product->quantity < $item['quantity']) {
                    throw new Exception('Out of stock');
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
            } catch (\Exception $e) {
             return response()->json(['message' => 'Order creation failed', 'error' => $e->getMessage()], 500);
            }

            Mail::to("lithqabalan@gmail.com")->send(new OrderEmail($order));
            $pdf = Pdf::LoadView('invoice', ['order' => $order]);
            
            $pdf->save(storage_path('app/invoices/invoice_' . $order->id . '.pdf'));
        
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




   public function getHotProducts()
{
    $start = microtime(true);
    $cacheKey = 'best_selling_products';

    // 1. محاولة جلب البيانات
    $bestSellingProducts = Cache::get($cacheKey);
    $cacheStatus = 'HIT';

    // 2. إذا لم توجد، قم بجلبها من القاعدة وتخزينها
    if (!$bestSellingProducts) {
        $cacheStatus = 'MISS';
        $bestSellingProducts = Product::query()
            ->withSum('orderItems', 'quantity')
            ->orderByDesc('order_items_sum_quantity')
            ->take(10)
            ->get();
        
        Cache::put($cacheKey, $bestSellingProducts, now()->addHour());
    }

    $executionTime = round((microtime(true) - $start) * 1000, 2);

    return response()->json([
        'cache_status' => $cacheStatus,
        'execution_time_ms' => $executionTime,
        'products_count' => $bestSellingProducts->count(),
    ]);
}
public function users(){
   $users=User::with('orders')->get();
  // $users = User::all();
    foreach($users as $user){
         $user->orders;
    }
    return response()->json([
        'message' => 'Users retrieved successfully',
    ]);
  
}
public function checkout1(Request $request)
    {
        // تسجيل المنفذ في السجل
        
        // 1. التحقق من المدخلات
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1'
        ]);
        
        
         $requestId = Str::uuid();
    $serverPort = request()->server('SERVER_PORT');
          
        $productIds = collect($request->items)->pluck('product_id')->sort()->implode('-');
        $lockKey = "checkout_lock_{$productIds}";
        Log::error(
            "lockKey: {$lockKey}, Request [{$requestId}] started on port {$serverPort}."
        );
        
       
       
      $lock = Cache::lock($lockKey, 10);

    
    

        try {
            return $lock->block(10, function () use ($request) {
                
                return DB::transaction(function () use ($request) {
                    $total = 0;
                    $orderItems = [];

                    // جلب المنتجات مع القفل على مستوى قاعدة البيانات (للأمان الإضافي)
                    $productIds = collect($request->items)->pluck('product_id');
                    $products = Product::whereIn('id', $productIds)
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    // معالجة المخزون
                    foreach ($request->items as $item) {
                        $product = $products->get($item['product_id']);

                        if (!$product || $product->quantity < $item['quantity']) {
                            throw new \Exception("Product {$item['product_id']} is out of stock.");
                        }

                        $product->decrement('quantity', $item['quantity']);
                        
                        $total += $product->price * $item['quantity'];
                        $orderItems[] = [
                            'product_id' => $product->id,
                            'quantity'   => $item['quantity'],
                            'price'      => $product->price,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

                    // إنشاء الطلب
                    $order = Order::create([
                        'user_id' => $request->user_id,
                        'total_price' => $total,
                        'status' => 'completed'
                    ]);

                    // ربط العناصر بالطلب
                    foreach ($orderItems as &$item) {
                        $item['order_id'] = $order->id;
                    }
                    OrderItem::insert($orderItems);

                    // المهام الجانبية
                  
                     Log::error("Request  completed successfully.");
                    return response()->json(['message' => 'Order Created Successfully', 'order_id' => $order->id]);
                });
            });

        } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
            // في حال فشل الحصول على القفل خلال 10 ثوانٍ
            return response()->json(['message' => 'System is busy, please try again.'], 429);
        } catch (Exception $e) {
            // في حال نفاد المخزون أو خطأ آخر
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
