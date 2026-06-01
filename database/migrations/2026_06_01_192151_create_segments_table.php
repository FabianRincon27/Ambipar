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
        Schema::create('segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained()->onDelete('cascade');
            $table->integer('order');
            $table->string('start_address');
            $table->decimal('start_lat', 10,7);
            $table->decimal('start_lng', 10,7);
            $table->string('end_address');
            $table->decimal('end_lat', 10,7);
            $table->decimal('end_lng', 10,7);
            $table->decimal('distance', 10,7);
            $table->integer('duration_minutes');
            $table->text('instructions')->nullable();
            $table->text('polyline')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('segments');
    }
};
