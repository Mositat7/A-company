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
        Schema::create('brands', function (Blueprint $table) {
            $table->string('id', 80)->primary();
            $table->string('name', 120);
            $table->string('image_id', 80)->nullable()->index();
            $table->unsignedInteger('position')->default(0)->index();
            $table->timestamps();

            $table->foreign('image_id')->references('id')->on('images')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
