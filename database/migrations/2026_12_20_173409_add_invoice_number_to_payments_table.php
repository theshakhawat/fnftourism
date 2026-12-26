<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('invoice_number', 30)->nullable()->unique()->after('tran_id');
        });

        // Payments that were already paid get their invoice number too.
        DB::table('payments')
            ->where('status', 'paid')
            ->orderBy('id')
            ->get(['id', 'paid_at', 'created_at'])
            ->each(fn (object $payment) => DB::table('payments')->where('id', $payment->id)->update([
                'invoice_number' => sprintf('INV-%s-%06d', date('Y', strtotime($payment->paid_at ?? $payment->created_at)), $payment->id),
            ]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['invoice_number']);
            $table->dropColumn('invoice_number');
        });
    }
};
