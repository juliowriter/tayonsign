<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('envelopes', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->uuid('guest_token')->nullable()->index();
            $t->string('sender_name', 120)->nullable();
            $t->string('sender_email', 190)->nullable()->index();
            $t->timestamp('sender_verified_at')->nullable();
            $t->string('title', 190);
            $t->text('message')->nullable();
            $t->string('locale', 8)->default('en');
            // draft | sent | completed | declined | voided | expired | held
            $t->string('status', 16)->default('draft')->index();
            $t->string('routing', 12)->default('sequential'); // sequential | parallel
            $t->boolean('is_template_draft')->default(false);
            $t->timestamp('expires_at')->nullable();
            $t->unsignedTinyInteger('reminder_first_days')->default(2);
            $t->unsignedTinyInteger('reminder_every_days')->default(3);
            $t->unsignedTinyInteger('reminder_max')->default(3);
            $t->string('verification_id', 16)->nullable()->unique();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('completed_at')->nullable()->index();
            $t->timestamp('voided_at')->nullable();
            $t->string('void_reason', 500)->nullable();
            $t->string('held_reason', 500)->nullable();
            $t->char('final_sha256', 64)->nullable()->index();
            $t->char('certificate_sha256', 64)->nullable()->index();
            $t->string('final_path')->nullable();
            $t->string('certificate_path')->nullable();
            $t->unsignedBigInteger('final_bytes')->nullable();
            $t->json('seal_info')->nullable();
            $t->foreignId('tayon_connection_id')->nullable();
            $t->string('tayon_push_status', 16)->nullable(); // pending | done | failed
            $t->json('tayon_push_info')->nullable();
            $t->foreignId('template_id')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 500)->nullable();
            $t->timestamp('last_activity_at')->nullable()->index();
            // deletion is never silent: delete_requested_at → (grace) → purged_at, the row stays as a tombstone
            $t->timestamp('delete_requested_at')->nullable();
            $t->string('delete_reason', 32)->nullable(); // owner | draft_inactive | closed_retention
            $t->timestamp('purge_after')->nullable()->index();
            $t->timestamp('purged_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'status']);
        });

        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('envelope_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(0);
            $t->string('name', 190);
            $t->string('source', 16)->default('upload'); // upload | tayon | template
            $t->char('upload_sha256', 64)->index();       // exactly what was uploaded
            $t->char('sha256', 64)->index();              // normalized PDF shown to signers
            $t->string('path')->nullable();               // vault path (normalized)
            $t->unsignedBigInteger('bytes');
            $t->unsignedSmallInteger('pages');
            $t->json('page_sizes');                       // [[w,h] in pt, ...]
            $t->timestamps();
        });

        Schema::create('recipients', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('envelope_id')->constrained()->cascadeOnDelete();
            $t->string('role', 8)->default('signer'); // signer | cc
            $t->string('name', 120);
            $t->string('email', 190)->index();
            $t->string('company', 120)->nullable();
            $t->unsignedSmallInteger('routing_order')->default(1);
            $t->string('auth', 12)->default('link'); // link | email_otp
            $t->unsignedTinyInteger('color')->default(0);
            $t->char('token_hash', 64)->nullable()->unique();
            // pending | sent | viewed | signed | declined | cc
            $t->string('status', 12)->default('pending');
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('viewed_at')->nullable();
            $t->timestamp('otp_verified_at')->nullable();
            $t->timestamp('consented_at')->nullable();
            $t->foreignId('disclosure_id')->nullable();
            $t->timestamp('signed_at')->nullable();
            $t->timestamp('declined_at')->nullable();
            $t->string('decline_reason', 1000)->nullable();
            $t->string('sign_ip', 45)->nullable();
            $t->string('sign_user_agent', 500)->nullable();
            $t->timestamp('last_reminded_at')->nullable();
            $t->unsignedTinyInteger('reminders_sent')->default(0);
            $t->string('tayon_contact_uid', 40)->nullable();
            $t->string('template_role', 60)->nullable();
            $t->timestamps();
        });

        Schema::create('fields', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('envelope_id')->constrained()->cascadeOnDelete();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->foreignId('recipient_id')->constrained()->cascadeOnDelete();
            // signature | initials | date | text | checkbox | name | email | company | dropdown | radio
            $t->string('type', 12);
            $t->unsignedSmallInteger('page');
            $t->decimal('x', 8, 6);
            $t->decimal('y', 8, 6);
            $t->decimal('w', 8, 6);
            $t->decimal('h', 8, 6);
            $t->boolean('required')->default(true);
            $t->string('label', 120)->nullable();
            $t->json('options')->nullable();
            $t->text('value')->nullable();
            $t->timestamp('filled_at')->nullable();
            $t->timestamps();
        });

        Schema::create('signatures', function (Blueprint $t) {
            $t->id();
            $t->foreignId('envelope_id')->constrained()->cascadeOnDelete();
            $t->foreignId('recipient_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10);   // signature | initials
            $t->string('method', 10); // typed | drawn | uploaded
            $t->string('typed_text', 120)->nullable();
            $t->string('font', 40)->nullable();
            $t->string('path');       // vault path (PNG)
            $t->char('sha256', 64);
            $t->timestamp('adopted_at');
            $t->timestamps();
        });

        Schema::create('saved_signatures', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10);
            $t->string('method', 10);
            $t->string('typed_text', 120)->nullable();
            $t->string('font', 40)->nullable();
            $t->string('path');
            $t->timestamps();
            $t->unique(['user_id', 'kind']);
        });

        // Append-only: one hash chain per envelope. Guarded by triggers below and by the model.
        Schema::create('audit_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('envelope_id')->index();
            $t->unsignedInteger('seq');
            $t->string('event', 40);
            $t->string('actor_type', 12); // sender | recipient | system | admin | public
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('actor_label', 200)->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 500)->nullable();
            $t->json('payload')->nullable();
            $t->dateTime('occurred_at', 6);
            $t->char('prev_hash', 64);
            $t->char('hash', 64);
            $t->unique(['envelope_id', 'seq']);
        });

        Schema::create('audit_checkpoints', function (Blueprint $t) {
            $t->id();
            $t->date('day')->unique();
            $t->unsignedInteger('events');
            $t->unsignedBigInteger('last_event_id')->nullable();
            $t->char('digest', 64);
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('disclosures', function (Blueprint $t) {
            $t->id();
            $t->string('locale', 8);
            $t->unsignedInteger('version');
            $t->string('title', 190);
            $t->longText('body');
            $t->char('sha256', 64);
            $t->timestamp('published_at');
            $t->unique(['locale', 'version']);
        });

        Schema::create('templates', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name', 190);
            $t->text('message')->nullable();
            $t->string('routing', 12)->default('sequential');
            $t->json('roles');      // [{key, name, role, order, auth}]
            $t->json('documents');  // [{name, path, sha256, bytes, pages, page_sizes}]
            $t->json('fields');     // [{role, doc, type, page, x, y, w, h, required, label, options}]
            $t->unsignedInteger('uses')->default(0);
            $t->timestamps();
        });

        Schema::create('sender_verifications', function (Blueprint $t) {
            $t->id();
            $t->string('email', 190)->index();
            $t->char('code_hash', 64);
            $t->uuid('guest_token')->nullable();
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('verified_at')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });

        Schema::create('recipient_otps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recipient_id')->constrained()->cascadeOnDelete();
            $t->char('code_hash', 64);
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->timestamps();
        });

        Schema::create('email_checks', function (Blueprint $t) {
            $t->id();
            $t->string('email', 190)->unique();
            $t->string('result', 8); // valid | bad
            $t->string('reason', 60)->nullable();
            $t->string('suggestion', 190)->nullable();
            $t->boolean('fail_open')->default(false);
            $t->timestamp('checked_at');
        });

        Schema::create('email_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('envelope_id')->nullable()->index();
            $t->foreignId('recipient_id')->nullable();
            $t->string('type', 32)->index();
            $t->string('to_email', 190)->index();
            $t->string('to_name', 120)->nullable();
            $t->string('reply_to', 190)->nullable();
            $t->string('subject', 255);
            $t->mediumText('html');
            $t->string('status', 10)->default('queued')->index(); // queued | sent | failed | suppressed
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->string('error', 500)->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });

        Schema::create('suppressions', function (Blueprint $t) {
            $t->id();
            $t->string('recipient_email', 190);
            $t->string('sender_email', 190)->nullable(); // null = from every sender
            $t->timestamp('created_at')->nullable();
            $t->unique(['recipient_email', 'sender_email']);
        });

        Schema::create('abuse_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('envelope_id')->nullable()->index();
            $t->foreignId('recipient_id')->nullable();
            $t->string('reporter_email', 190)->nullable();
            $t->string('reason', 32); // spam | phishing | fraud | other
            $t->text('details')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('status', 10)->default('open')->index(); // open | resolved
            $t->foreignId('resolved_by')->nullable();
            $t->string('resolution', 32)->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });

        Schema::create('sender_flags', function (Blueprint $t) {
            $t->id();
            $t->string('email', 190)->unique();
            $t->string('status', 10); // blocked | trusted
            $t->string('reason', 500)->nullable();
            $t->foreignId('admin_id')->nullable();
            $t->timestamps();
        });

        Schema::create('retention_notices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('envelope_id')->index();
            $t->string('kind', 32);
            $t->timestamp('notified_at');
            $t->timestamp('purge_at');
            $t->timestamp('done_at')->nullable();
            $t->unique(['envelope_id', 'kind']);
        });

        Schema::create('exports', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('status', 10)->default('pending'); // pending | ready | failed | expired
            $t->string('path')->nullable();
            $t->unsignedBigInteger('bytes')->nullable();
            $t->unsignedInteger('envelopes')->default(0);
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });

        Schema::create('tayon_connections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('label', 120)->nullable();
            $t->text('token');
            $t->string('account_name', 190)->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });

        Schema::create('admin_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 64);
            $t->string('target_type', 32)->nullable();
            $t->unsignedBigInteger('target_id')->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
        });

        $this->appendOnlyTriggers();
    }

    /** The audit trail can be inserted into, never changed or removed. */
    protected function appendOnlyTriggers(): void
    {
        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::unprepared("CREATE TRIGGER audit_events_no_update BEFORE UPDATE ON audit_events FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_events is append-only'");
            DB::unprepared("CREATE TRIGGER audit_events_no_delete BEFORE DELETE ON audit_events FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_events is append-only'");
            DB::unprepared("CREATE TRIGGER audit_checkpoints_no_update BEFORE UPDATE ON audit_checkpoints FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_checkpoints is append-only'");
            DB::unprepared("CREATE TRIGGER audit_checkpoints_no_delete BEFORE DELETE ON audit_checkpoints FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_checkpoints is append-only'");
        } elseif ($driver === 'sqlite') {
            foreach (['audit_events', 'audit_checkpoints'] as $table) {
                DB::unprepared("CREATE TRIGGER {$table}_no_update BEFORE UPDATE ON {$table} BEGIN SELECT RAISE(ABORT, '{$table} is append-only'); END");
                DB::unprepared("CREATE TRIGGER {$table}_no_delete BEFORE DELETE ON {$table} BEGIN SELECT RAISE(ABORT, '{$table} is append-only'); END");
            }
        }
    }

    public function down(): void
    {
        // Rolling back would destroy legal records. Restore from backup instead.
        throw new RuntimeException('The SimpleSign schema cannot be rolled back.');
    }
};
