<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class MonthlyReport extends Model
{
     use HasFactory;
    protected $table = 'monthly_reports';

    // الأعمدة اللي مسموح تترسل عن طريق mass assignment
    protected $fillable = [
        'institute_id',
        'year',
        'month',
        'total_paid_amount',
        'total_unpaid_amount',
        'invoice_count_paid',
        'invoice_count_unpaid',
        'daily_breakdown',
        'generated_at',
    ];

    // نحدد أن daily_breakdown عبارة عن JSON
    protected $casts = [
        'daily_breakdown' => 'array',
        'generated_at' => 'datetime',
    ];

    // العلاقة مع المعهد (إذا عندك جدول institutes)
    public function institute()
    {
        return $this->belongsTo(Institute::class);
    }
}
