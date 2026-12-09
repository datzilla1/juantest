<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->foreignId('source_match_one_id')->nullable()->after('match_number')->constrained('matches')->nullOnDelete();
            $table->foreignId('source_match_two_id')->nullable()->after('source_match_one_id')->constrained('matches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropForeign(['source_match_one_id']);
            $table->dropForeign(['source_match_two_id']);
            $table->dropColumn(['source_match_one_id', 'source_match_two_id']);
        });
    }
};
