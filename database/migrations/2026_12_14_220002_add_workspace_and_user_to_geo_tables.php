<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    public function up(): void
    {
        Schema::table('geo_folders', function (Blueprint $table) {
            $table->foreignId('workspace_id')->nullable()->after('id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->after('workspace_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('geo_layers', function (Blueprint $table) {
            $table->foreignId('workspace_id')->nullable()->after('id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->after('workspace_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('geo_layers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('workspace_id');
        });

        Schema::table('geo_folders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('workspace_id');
        });
    }
};
