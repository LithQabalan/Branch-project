<?php

namespace App\Jobs;

use App\Http\Middleware\JopLogger;
use App\Models\Order;
// use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;


class GenerateSalesReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public array $orderIds;
    public string $chunkKey;

    public int $tries = 3;
    public array $backoff = [5, 10, 15];
    

    public function __construct(array $orderIds, string $chunkKey)
    {
        $this->orderIds = $orderIds;
        $this->chunkKey = $chunkKey;
    }

    public function handle()
    {
    //      if ($this->chunkKey === 'chunk_1') {
    //     throw new Exception("Error Proc essing Request", 1);
        
    // }
        new JopLogger();

        $orders = Order::with('orderItems')
            ->whereIn('id', $this->orderIds)
            ->get();

        foreach ($orders as $order) {

            $total = $order->orderItems->sum(function ($item) {
                return $item->price * $item->quantity;
            });

            $order->update([
                'total_price' => $total
            ]);
        }
      
      
    }

   
}