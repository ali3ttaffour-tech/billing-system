<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('monthly_reports', function (Blueprint $table) {
            $table->id();
             // كل تقرير مرتبط بمعهد، لأن الـ admin/employee صلاحياته حسب معهده
            $table->foreignId('institute_id')->constrained()->onDelete('cascade');

            $table->unsignedSmallInteger('year');   // مثال: 2025
            $table->unsignedTinyInteger('month');   // 1..12

            // إجماليات
            $table->decimal('total_paid_amount', 12, 2)->default(0);
            $table->decimal('total_unpaid_amount', 12, 2)->default(0);
            $table->unsignedInteger('invoice_count_paid')->default(0);
            $table->unsignedInteger('invoice_count_unpaid')->default(0);

            // تفصيل يومي (JSON): لكل يوم paid/unpaid ومش عددهم
            $table->json('daily_breakdown')->nullable();

            $table->timestamp('generated_at'); // وقت توليد التقرير
            $table->timestamps();

            // تقرير واحد لكل (معهد، سنة، شهر)
            $table->unique(['institute_id', 'year', 'month']);
        
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monthly_reports');
    }
};
