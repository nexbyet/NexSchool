<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_only_student_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_only_student_id')->constrained('bus_only_students')->onDelete('cascade');
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade');
            $table->decimal('fee_sem1', 10, 2)->default(0);
            $table->decimal('fee_sem2', 10, 2)->default(0);
            $table->decimal('carry_forward_amount', 10, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['bus_only_student_id', 'academic_year_id'], 'bus_fee_student_year_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_only_student_fees');
    }
};
