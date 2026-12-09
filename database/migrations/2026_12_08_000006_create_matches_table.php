<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('matches', function (Blueprint $table) { $table->id(); $table->foreignId('tournament_id')->constrained()->cascadeOnDelete(); $table->unsignedInteger('round'); $table->unsignedInteger('match_number'); $table->foreignId('player_one_id')->nullable()->constrained('users')->nullOnDelete(); $table->foreignId('player_two_id')->nullable()->constrained('users')->nullOnDelete(); $table->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete(); $table->foreignId('moderator_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('status')->default('pending'); $table->string('vod_url')->nullable(); $table->timestamps(); $table->unique(['tournament_id', 'round', 'match_number']); }); }
    public function down(): void { Schema::dropIfExists('matches'); }
};
