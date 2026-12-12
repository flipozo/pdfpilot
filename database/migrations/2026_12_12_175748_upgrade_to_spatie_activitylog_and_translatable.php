<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('audit_logs');

        Schema::table('pages', function (Blueprint $table) {
            $table->text('title')->change();
            $table->text('meta_description')->nullable()->change();
        });

        Schema::table('blog_categories', function (Blueprint $table) {
            $table->text('name')->change();
            $table->text('description')->nullable()->change();
        });

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->text('title')->change();
            $table->text('excerpt')->nullable()->change();
        });

        Schema::table('faqs', function (Blueprint $table) {
            $table->text('question')->change();
        });
    }

    public function down(): void
    {
        //
    }
};
