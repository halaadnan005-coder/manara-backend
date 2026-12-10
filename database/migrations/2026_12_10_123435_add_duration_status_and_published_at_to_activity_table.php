<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity', function (Blueprint $table) {
            $table->integer('duration')->default(10);
            $table->enum('status', ['published', 'in_progress', 'ended'])
                  ->default('published');
            $table->timestamp('published_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('activity', function (Blueprint $table) {
            $table->dropColumn([
                'duration',
                'status',
                'published_at',
            ]);
        });
    }
};
