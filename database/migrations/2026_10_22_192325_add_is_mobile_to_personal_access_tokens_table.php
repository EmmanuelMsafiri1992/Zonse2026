<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tokens made when someone signs in on the Android or iOS app. They share the API's keys table
 * but are not API keys: they stay off the API keys page and do not count towards its limit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->boolean('is_mobile')->default(false)->after('workspace_id');
        });
    }

    public function down(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->dropColumn('is_mobile');
        });
    }
};
