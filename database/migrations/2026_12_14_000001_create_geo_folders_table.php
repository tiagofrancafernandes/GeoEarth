<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    public function up(): void
    {
        Schema::create('geo_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('geo_folders')->cascadeOnDelete();
            $table->string('name');
            $table->string('color', 32)->default('#10b981');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_expanded')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geo_folders');
    }
};
