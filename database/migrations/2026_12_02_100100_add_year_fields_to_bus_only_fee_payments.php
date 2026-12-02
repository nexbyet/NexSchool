<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bus_only_fee_payments', function (Blueprint $table) {
            $table->foreignId('bus_only_student_fee_id')->nullable()->after('bus_only_student_id')
                ->constrained('bus_only_student_fees')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->after('bus_only_student_fee_id')
                ->constrained('academic_years')->nullOnDelete();
            $table->string('receipt_number', 30)->nullable()->after('semester');
            $table->foreignId('received_by')->nullable()->after('notes')
                ->constrained('users')->nullOnDelete();
            $table->index('receipt_number', 'bus_fee_payment_receipt_idx');
        });

        // Backfill: existing payments get the active academic year + a per-year fee row.
        if (!Schema::hasTable('bus_only_students') || !Schema::hasTable('bus_only_student_fees')) {
            return;
        }

        $yearId = DB::table('academic_years')->where('is_active', true)->value('id')
            ?? DB::table('academic_years')->orderByDesc('id')->value('id');

        if (!$yearId) {
            return;
        }

        $now = now();
        $students = DB::table('bus_only_students')->get();

        foreach ($students as $student) {
            $feeId = DB::table('bus_only_student_fees')
                ->where('bus_only_student_id', $student->id)
                ->where('academic_year_id', $yearId)
                ->value('id');

            if (!$feeId) {
                $feeId = DB::table('bus_only_student_fees')->insertGetId([
                    'bus_only_student_id' => $student->id,
                    'academic_year_id' => $yearId,
                    'fee_sem1' => $student->fee_sem1 ?? 0,
                    'fee_sem2' => $student->fee_sem2 ?? 0,
                    'carry_forward_amount' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('bus_only_fee_payments')
                ->where('bus_only_student_id', $student->id)
                ->whereNull('academic_year_id')
                ->update([
                    'academic_year_id' => $yearId,
                    'bus_only_student_fee_id' => $feeId,
                ]);
        }

        // Give existing payments a receipt number so the register looks consistent.
        $payments = DB::table('bus_only_fee_payments')
            ->whereNull('receipt_number')
            ->orderBy('id')
            ->get();

        $seq = (int) DB::table('bus_only_fee_payments')
            ->whereNotNull('receipt_number')
            ->pluck('receipt_number')
            ->reduce(function ($carry, $number) {
                if (preg_match('/^BUS(\d+)$/', $number, $m)) {
                    return max($carry, (int) $m[1]);
                }
                return $carry;
            }, 0);

        foreach ($payments as $payment) {
            $seq++;
            DB::table('bus_only_fee_payments')->where('id', $payment->id)->update([
                'receipt_number' => 'BUS' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('bus_only_fee_payments', function (Blueprint $table) {
            $table->dropIndex('bus_fee_payment_receipt_idx');
            $table->dropConstrainedForeignId('received_by');
            $table->dropColumn('receipt_number');
            $table->dropConstrainedForeignId('academic_year_id');
            $table->dropConstrainedForeignId('bus_only_student_fee_id');
        });
    }
};
