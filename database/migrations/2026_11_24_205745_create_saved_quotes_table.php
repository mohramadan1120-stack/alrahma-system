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
        Schema::create('saved_quotes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('customer_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('trip_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('created_by')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('seats')->default(1);
            $table->enum('transport_type', ['land', 'air']);
            $table->enum('room_type', ['single', 'double']);
            $table->boolean('with_breakfast')->default(false);
            $table->decimal('total_amount', 10, 2);
            $table->date('valid_until');
            $table->foreignUuid('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('saved_quotes');
    }
};
