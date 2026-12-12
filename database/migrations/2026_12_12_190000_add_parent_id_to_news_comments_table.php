<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news_comments', function (Blueprint $table): void {
            $table->foreignId('parent_id')
                ->nullable()
                ->after('news_id')
                ->constrained('news_comments')
                ->cascadeOnDelete();

            $table->index(['news_id', 'parent_id', 'created_at'], 'news_comments_thread_idx');
        });
    }

    public function down(): void
    {
        Schema::table('news_comments', function (Blueprint $table): void {
            $table->dropIndex('news_comments_thread_idx');
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
