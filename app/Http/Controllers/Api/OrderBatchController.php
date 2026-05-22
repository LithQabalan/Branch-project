<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateSalesReportJob;
use App\Models\Order;

use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

class OrderBatchController extends Controller
{
public function start()
{
    $jobs = []; 
    $i = 0;

    Order::whereYear('created_at', now()->year)
        ->select('id')
        ->chunkById(20, function ($orders) use (&$jobs, &$i) {

            $jobs[] = new GenerateSalesReportJob(
                $orders->pluck('id')->toArray(),
                'chunk_' . $i
            );

            $i++;
        });

  
    if (empty($jobs)) {
        return response()->json([
            'message' => 'No jobs found'
        ]);
    }

    $batch = Bus::batch($jobs)
        ->name('Daily Sales Batch')
        ->allowFailures()
        ->dispatch();

    return response()->json([
        'batch_id' => $batch->id
    ]);
}
   
  public function status($id)
{
    $batch = Bus::findBatch($id);

    return response()->json([
        'total' => $batch->totalJobsz,
        'done' => $batch->processedJobs(),
        'failed' => $batch->failedJobsCount,
        'pending' => $batch->pendingJobs,
        'finished' => $batch->finished(),
    ]);
}

    
    public function retryFailed($id)
{
    $batch = Bus::findBatch($id);

    foreach ($batch->failedJobIds as $failedJobId) {

        $failedJob = DB::table('failed_jobs')
            ->where('uuid', $failedJobId)
            ->first();

        if (!$failedJob) {
            continue;
        }

        $payload = json_decode($failedJob->payload);

        $job = unserialize($payload->data->command);

        dispatch($job);
    }

    return response()->json([
        'message' => 'Failed jobs re-dispatched'
    ]);
}
}
