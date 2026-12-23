<?php

use App\Models\EmailLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

// email_log.html is now encrypted at rest, and delivered emails keep only a copy without working links or codes.
// Converts the rows written before that (plain HTML): redact the delivered ones, then encrypt every row.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('email_log')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                try {
                    Crypt::decryptString($row->html);

                    continue; // already converted
                } catch (\Throwable) {
                }
                $html = in_array($row->status, ['sent', 'suppressed'], true) ? EmailLog::redact((string) $row->html, $row->type) : (string) $row->html;
                DB::table('email_log')->where('id', $row->id)->update(['html' => Crypt::encryptString($html)]);
            }
        });
    }

    public function down(): void
    {
        // not reversible: redacted links are gone; decrypting would only weaken storage
    }
};
