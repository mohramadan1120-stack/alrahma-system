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
        Schema::create('commissions', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('booking_id')->unique()->constrained()->restrictOnDelete();
    $table->foreignUuid('employee_id')->constrained('users')->restrictOnDelete();
    $table->decimal('trip_rate', 5, 2);
    $table->decimal('extras_rate', 5, 2);
    $table->decimal('trip_commission', 10, 2);
    $table->decimal('extras_commission', 10, 2);
    $table->decimal('total_commission', 10, 2);
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commissions');
    }
};
