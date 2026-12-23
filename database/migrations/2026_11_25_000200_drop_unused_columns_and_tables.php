<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Never used: envelopes.is_template_draft (always false) and saved_signatures (no feature reads or writes it).
// The table is only dropped when empty, so no data can be lost.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('envelopes', 'is_template_draft')) {
            Schema::table('envelopes', fn (Blueprint $t) => $t->dropColumn('is_template_draft'));
        }
        if (Schema::hasTable('saved_signatures') && DB::table('saved_signatures')->count() === 0) {
            Schema::drop('saved_signatures');
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('envelopes', 'is_template_draft')) {
            Schema::table('envelopes', fn (Blueprint $t) => $t->boolean('is_template_draft')->default(false));
        }
    }
};
