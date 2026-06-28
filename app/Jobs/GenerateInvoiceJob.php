<?php

namespace App\Jobs;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public $order ;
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
       
        $pdf= Pdf::LoadView('invoice', ['order' => $this->order]);
        $pdf->save(storage_path('app/invoices/invoice_' . $this->order->id . '.pdf'));

    }
}
