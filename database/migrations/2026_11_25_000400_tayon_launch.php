<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tayon launch (Apps → Doc Sign): link users to their Tayon login and mark the automatic connection. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('tayon_account_uid', 40)->nullable()->unique()->after('email');
            $t->string('created_via', 16)->default('password')->after('tayon_account_uid'); // password | tayon
        });
        Schema::table('tayon_connections', function (Blueprint $t) {
            $t->string('source', 16)->default('manual')->after('user_id'); // manual | tayon_launch
            $t->string('tayon_account_uid', 40)->nullable()->index()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('tayon_connections', function (Blueprint $t) {
            $t->dropIndex(['tayon_account_uid']);
            $t->dropColumn(['source', 'tayon_account_uid']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['tayon_account_uid']);
            $t->dropColumn(['tayon_account_uid', 'created_via']);
        });
    }
};
