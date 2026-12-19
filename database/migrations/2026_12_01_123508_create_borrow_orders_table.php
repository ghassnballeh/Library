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
    Schema::create('borrow_orders', function (Blueprint $table)
     {

        $table->id();

        $table->foreignId('user_id')
              ->constrained()
              ->restrictOnDelete();
        $table->text('location');
        $table->string('status')->default('pending');
        $table->string('payment_status')->default('unpaid');
        $table->text('payment_details')->nullable();
        
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('borrow_orders');
    }
};
