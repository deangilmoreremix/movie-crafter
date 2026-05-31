<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->string('openai_response_id')->nullable()->after('error');
            $table->string('supabase_tenant_id')->nullable()->after('openai_response_id');
        });
    }

    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->dropColumn(['openai_response_id', 'supabase_tenant_id']);
        });
    }
};
