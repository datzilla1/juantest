<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('tournaments', function (Blueprint $table) { $table->id(); $table->foreignId('created_by')->constrained('users')->cascadeOnDelete(); $table->string('name'); $table->text('description')->nullable(); $table->dateTime('starts_at'); $table->unsignedInteger('player_limit'); $table->unsignedInteger('alternate_limit')->default(0); $table->string('status')->default('draft'); $table->string('region', 8)->default('LAN'); $table->timestamps(); }); }
    public function down(): void { Schema::dropIfExists('tournaments'); }
};
