<?php

namespace App\Http\Controllers;

use App\Models\Product;


use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    public function updateProduct($product_id, $quantity)
    {
        DB::beginTransaction();

        try {
            $product = Product::find($product_id);

            if (!$product) {
                DB::rollBack();
                return response()->json(['message' => 'المنتج غير موجود'], 404);
            }

            if ($product->quantity < $quantity) {
                DB::rollBack();
                return response()->json(['message' => 'الكمية غير كافية'], 400);
            }

            $product->quantity -= $quantity;
            $product->save();

            DB::commit();

            return response()->json([
                'message' => 'تم تحديث الكمية بنجاح'
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'حدث خطأ أثناء التحديث'
            ], 500);
        }
    }
public function raceConditionDemo($id)
{
    $requestId = uniqid();
    $host = gethostname();
    $port = $_SERVER['SERVER_PORT'] ?? 'unknown';

    Log::error("[$requestId] START | Host:$host | Port:$port");

    
$product = DB::table('products')->find($id); // قراءة مستقلة


DB::table('products')->where('id', $id)->decrement('quantity');



    if (!$product) {
        Log::error("[$requestId] Product not found");
        return response()->json(['message' => 'not found'], 404);
    }

    Log::error("[$requestId] Read Quantity: {}", [$product->quantity]);

    // هنا محاكاة التأخير: هذا سيجعل أي سيرفر آخر يقرأ نفس القيمة القديمة قبل أن يحفظ السيرفر الحالي
    usleep(3000000); // تأخير نصف ثانية (3 ثوان)

  

    Log::error("[$requestId] Final Quantity: {}", [$product->quantity]);

    return response()->json([
        'message' => 'done',
        'host' => $host,
        'port' => $port
    ]);
}
}

