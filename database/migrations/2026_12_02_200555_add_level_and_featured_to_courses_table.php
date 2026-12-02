<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('level')->default('beginner')->after('description');
            $table->boolean('is_featured')->default(false)->after('is_premium');

            $table->index(['status', 'is_featured']);
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['status', 'is_featured']);
            $table->dropColumn(['level', 'is_featured']);
        });
    }
};
