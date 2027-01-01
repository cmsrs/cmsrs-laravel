<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('comments');

        if (Schema::hasColumn('pages', 'commented')) {
            Schema::table('pages', function (Blueprint $table): void {
                $table->dropColumn('commented');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('pages', 'commented')) {
            Schema::table('pages', function (Blueprint $table): void {
                $table->boolean('commented')->default(false);
            });
        }

        if (! Schema::hasTable('comments')) {
            Schema::create('comments', function (Blueprint $table): void {
                $table->id();
                $table->text('content')->nullable();
                $table->foreignId('page_id')->nullable()->constrained()->cascadeOnDelete();
                $table->timestamps();
            });
        }
    }
};
