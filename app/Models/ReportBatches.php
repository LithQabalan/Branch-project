<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportBatches extends Model
{
    use HasFactory;
    protected $fillable = ['last_processed_id', 'finished'];
    
}
