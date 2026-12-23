<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Everyone signs at once by default; "in order" is an explicit choice. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('envelopes', fn (Blueprint $t) => $t->string('routing', 12)->default('parallel')->change());
        Schema::table('templates', fn (Blueprint $t) => $t->string('routing', 12)->default('parallel')->change());
    }

    public function down(): void
    {
        Schema::table('envelopes', fn (Blueprint $t) => $t->string('routing', 12)->default('sequential')->change());
        Schema::table('templates', fn (Blueprint $t) => $t->string('routing', 12)->default('sequential')->change());
    }
};
