<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// When an envelope was declined, voided or expired. The retention clock for closed envelopes starts here
// (it used updated_at, which any later save moved).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('envelopes', function (Blueprint $t) {
            $t->timestamp('closed_at')->nullable()->after('voided_at');
        });
        DB::table('envelopes')->whereIn('status', ['declined', 'voided', 'expired'])->update(['closed_at' => DB::raw('COALESCE(voided_at, updated_at)')]);
    }

    public function down(): void
    {
        Schema::table('envelopes', fn (Blueprint $t) => $t->dropColumn('closed_at'));
    }
};
