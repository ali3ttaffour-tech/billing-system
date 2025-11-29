<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment_Upfront extends Model
{
       use HasFactory;
          protected $guarded = [];
    public function invoice_paid() {
        return $this->belongsTo(Invoice_Paid::class);
    }
}
