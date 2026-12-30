<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_accounts', function (Blueprint $table) {
            $table->string('verified_name')->nullable()->after('display_number');
            $table->string('business_id')->nullable()->after('waba_id');
            $table->string('connection_mode')->default('cloud')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_accounts', function (Blueprint $table) {
            $table->dropColumn(['verified_name', 'business_id', 'connection_mode']);
        });
    }
};
