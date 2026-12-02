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
        Schema::create('products', function (Blueprint $table) {
            $table->string('id', 80)->primary();
            $table->string('name', 120);
            $table->string('brand_id', 80)->index();
            $table->string('category_id', 80)->index();
            $table->string('image_id', 80)->nullable()->index();
            $table->string('type', 120)->nullable();
            $table->string('model', 120)->nullable();
            $table->text('description');
            $table->boolean('sample')->default(false);
            $table->unsignedInteger('position')->default(0)->index();
            $table->timestamps();

            $table->foreign('brand_id')->references('id')->on('brands')->restrictOnDelete();
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
            $table->foreign('image_id')->references('id')->on('images')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
