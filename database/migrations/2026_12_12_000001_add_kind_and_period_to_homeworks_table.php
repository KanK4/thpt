<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homeworks', function (Blueprint $table) {
            $table->string('kind', 20)->default('homework')->after('teacher_id'); // homework | test | other
            $table->foreignId('period_id')->nullable()->after('kind')->constrained('periods')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('homeworks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('period_id');
            $table->dropColumn('kind');
        });
    }
};