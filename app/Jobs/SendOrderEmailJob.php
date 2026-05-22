<?php

namespace App\Jobs;


use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

use function PHPUnit\Framework\throwException;

class SendOrderEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public $order;
    public $tries = 3;
  
    public $backoff = [5, 10, 15];
    
    public function __construct($order)
    {
        $this->order = $order;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
      //throwException(new \Exception('Failed to send email'));
        
        Mail::raw(
            'Your order #' . $this->order->id . ' has been created successfully.',
            function ($message) {
                $message->to('lithqabalan@gmail.com')
                    ->subject('Order Confirmation');
           
    });
          }

}