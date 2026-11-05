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
        Schema::create('incoming_good_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incoming_good_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->index();
            $table->string('name', 200);
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('quantity');
            $table->string('unit', 40);
            $table->unsignedBigInteger('total');
            $table->date('expired_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incoming_good_items');
    }
};
