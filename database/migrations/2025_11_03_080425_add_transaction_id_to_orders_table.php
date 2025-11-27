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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_reference')->nullable()->after('payment_status');
            $table->string('transaction_id')->nullable()->after('payment_reference');
            $table->string('bakong_md5')->nullable()->after('transaction_id');
            $table->text('bakong_qr_payload')->nullable()->after('bakong_md5');
            $table->timestamp('bakong_paid_at')->nullable()->after('bakong_qr_payload');
            $table->json('payment_meta')->nullable()->after('bakong_paid_at');

            $table->unique('payment_reference');
            $table->unique('transaction_id');
            $table->unique('bakong_md5');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['payment_reference']);
            $table->dropUnique(['transaction_id']);
            $table->dropUnique(['bakong_md5']);

            $table->dropColumn([
                'payment_reference',
                'transaction_id',
                'bakong_md5',
                'bakong_qr_payload',
                'bakong_paid_at',
                'payment_meta',
            ]);
        });
    }
};
