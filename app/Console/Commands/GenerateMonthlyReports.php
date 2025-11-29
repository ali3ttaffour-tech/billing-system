<?php
namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Institute;
use App\Models\MonthlyReport;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateMonthlyReports extends Command
{
    // اسم الأمر (نستخدمه في الـ Scheduler)
    protected $signature = 'report:monthly {--year=} {--month=}';
    protected $description = 'Generate monthly income reports per institute';

    public function handle()
    {
        try {
            // الافتراضي: الشهر الماضي
            $year  = $this->option('year')  ?: now()->subMonth()->year;
            $month = $this->option('month') ?: now()->subMonth()->month;

            // بداية ونهاية الشهر (حسب issue_date في جدول invoices)
            $start = Carbon::createFromDate($year, $month, 1)->startOfDay();
            $end   = (clone $start)->endOfMonth();

            $institutes = Institute::query()->get();

            foreach ($institutes as $institute) {
                // نجيب فواتير هذا المعهد ضمن الشهر
                // مهم: نربط بالطالب لنفلتر حسب معهد الطالب
                $invoices = Invoice::query()
                    ->whereBetween('issue_date', [$start->toDateString(), $end->toDateString()])
                    ->whereHas('student', function ($q) use ($institute) {
                        $q->where('institute_id', $institute->id);
                    })
                    ->get(['id', 'amount', 'status', 'issue_date']);

                $totalPaid = $invoices->where('status', 'paid')->sum('amount');
                $totalUnpaid = $invoices->where('status', 'unpaid')->sum('amount');
                $countPaid = $invoices->where('status', 'paid')->count();
                $countUnpaid = $invoices->where('status', 'unpaid')->count();

                // تجهيز تفصيل يومي
                $period = CarbonPeriod::create($start, $end);
                $daily = [];

                foreach ($period as $date) {
                    $day = $date->toDateString();

                    $dayInvoices = $invoices->where('issue_date', $day);
                    $daily[$day] = [
                        'paid_amount'   => (float) $dayInvoices->where('status', 'paid')->sum('amount'),
                        'unpaid_amount' => (float) $dayInvoices->where('status', 'unpaid')->sum('amount'),
                        'paid_count'    => $dayInvoices->where('status', 'paid')->count(),
                        'unpaid_count'  => $dayInvoices->where('status', 'unpaid')->count(),
                    ];
                }

                // حفظ أو تحديث التقرير (unique per institute+year+month)
                MonthlyReport::updateOrCreate(
                    [
                        'institute_id' => $institute->id,
                        'year' => $year,
                        'month' => $month,
                    ],
                    [
                        'total_paid_amount'   => $totalPaid,
                        'total_unpaid_amount' => $totalUnpaid,
                        'invoice_count_paid'  => $countPaid,
                        'invoice_count_unpaid'=> $countUnpaid,
                        'daily_breakdown'     => $daily,
                        'generated_at'        => now(),
                    ]
                );
            }

            $this->info("Monthly reports generated for $month/$year successfully.");
            return self::SUCCESS;

        } catch (\Throwable $e) {
            $this->error('Failed to generate monthly reports: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}

