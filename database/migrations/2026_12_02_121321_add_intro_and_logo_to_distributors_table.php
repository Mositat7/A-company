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
        Schema::table('distributors', function (Blueprint $table) {
            $table->string('image_id', 80)->nullable()->after('name')->index();
            $table->text('intro')->nullable()->after('image_id');

            $table->foreign('image_id')->references('id')->on('images')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('distributors', function (Blueprint $table) {
            $table->dropForeign(['image_id']);
            $table->dropColumn(['image_id', 'intro']);
        });
    }
};
