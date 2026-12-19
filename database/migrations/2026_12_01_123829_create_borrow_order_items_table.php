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
    Schema::create('borrow_order_items', function (Blueprint $table) {
        $table->id();

        $table->foreignId('order_id')
              ->constrained('borrow_orders')
              ->cascadeOnDelete();
        $table->foreignId('book_id')
              ->constrained()
              ->restrictOnDelete();
        $table->unsignedInteger('quantity');
        $table->date('return_date');
        $table->timestamp('returned_at')->nullable();

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('borrow_order_items');
    }
};
