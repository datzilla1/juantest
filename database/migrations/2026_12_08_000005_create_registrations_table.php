<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('registrations', function (Blueprint $table) { $table->id(); $table->foreignId('tournament_id')->constrained()->cascadeOnDelete(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->string('status')->default('pending'); $table->unsignedInteger('seed')->nullable(); $table->timestamp('checked_in_at')->nullable(); $table->timestamps(); $table->unique(['tournament_id', 'user_id']); }); }
    public function down(): void { Schema::dropIfExists('registrations'); }
};
