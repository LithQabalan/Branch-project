<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Facades\DB;


class ProductController extends Controller
{
    public function updateProduct($product_id, $quantity)
    {
        DB::beginTransaction();

        try {
            $product = Product::lockForUpdate()->find($product_id);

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
}

