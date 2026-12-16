<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);                      // dp | pelunasan
            $table->string('external_id', 40)->unique();     // dikirim ke Xendit
            $table->string('gateway_id', 64)->nullable()->index(); // id invoice di Xendit
            $table->string('label');
            $table->unsignedBigInteger('dpp');
            $table->unsignedBigInteger('ppn');
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('pending'); // pending | paid | expired | cancelled
            $table->text('url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('method', 60)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
