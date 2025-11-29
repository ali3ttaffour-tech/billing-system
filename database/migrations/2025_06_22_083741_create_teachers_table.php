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
        Schema::create('teachers', function (Blueprint $table) {
            $table->id(); 
           $table->foreignId('institute_id')->constrained()->onDelete('cascade');
           $table->string('name');
           $table->string('email')->unique();
           $table->string('phone')->nullable();
          $table->string('material')->nullable();
            $table->date('enrollments_date');
            $table->timestamps();
        });
    }

   
    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
