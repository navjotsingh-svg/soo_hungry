<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('language', 16);
            $table->string('category', 32);
            $table->text('body');
            $table->string('meta_template_id')->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('rejection_reason')->nullable();
            $table->timestamps();
            $table->unique(['merchant_id', 'name', 'language']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_templates');
    }
};
