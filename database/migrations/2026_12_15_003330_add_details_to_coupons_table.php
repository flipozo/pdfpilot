<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->string('title', 120)->nullable()->after('id');
            $table->unsignedInteger('priority')->default(0)->after('code');
            $table->timestamp('starts_at')->nullable()->after('used_count');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['title', 'priority', 'starts_at']);
        });
    }
};
