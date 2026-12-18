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
        Schema::create('orders', function (Blueprint $table) {
             $table->id();
             $table->foreignId('user_id')->constrained()->restrictOnDelete();
             $table->enum('status', ['preparing', 'sent', 'received'])->default('preparing')->index();
             $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid');
             $table->decimal('total_price', 10, 2)->default(0);
             $table->string('location');
             $table->string('payment_info');
             $table->timestamp('borrower_confirmed_received_at')->nullable();
             $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
