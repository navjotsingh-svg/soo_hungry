<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_flows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('prompt');
            $table->string('kind', 32);
            $table->boolean('is_start')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('chat_flow_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chat_flow_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('label');
            $table->string('action', 32);
            $table->foreignId('target_flow_id')->nullable()->constrained('chat_flows')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_flow_options');
        Schema::dropIfExists('chat_flows');
    }
};
