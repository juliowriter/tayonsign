<?php

namespace App\Services;

use App\Models\AuditCheckpoint;
use App\Models\AuditEvent;
use App\Models\Envelope;
use App\Models\Recipient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Append-only, hash-chained audit trail. Each event's hash covers the previous hash and a
 * canonical JSON of the event, so any edit, removal or reordering breaks the chain.
 */
class AuditLog
{
    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    public function record(Envelope $envelope, string $event, array $payload = [], ?Recipient $recipient = null, ?string $actorType = null, ?string $actorLabel = null): AuditEvent
    {
        $req = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
        $actorType ??= $recipient ? 'recipient' : (auth()->check() && auth()->user()->is_admin && $event === 'admin_access' ? 'admin' : 'sender');
        $actorId = $recipient?->id ?? (in_array($actorType, ['sender', 'admin'], true) ? auth()->id() : null);
        $actorLabel ??= $recipient ? ($recipient->name.' <'.$recipient->email.'>') : ($actorType === 'sender'
            ? ($envelope->ownerEmail() ? trim($envelope->senderLabel().' <'.$envelope->ownerEmail().'>') : 'sender (email not yet confirmed)')
            : $actorType);

        return DB::transaction(function () use ($envelope, $event, $payload, $actorType, $actorId, $actorLabel, $req) {
            // serialize writers per envelope
            Envelope::whereKey($envelope->id)->lockForUpdate()->first(['id']);
            $last = AuditEvent::where('envelope_id', $envelope->id)->orderByDesc('seq')->first(['seq', 'hash']);
            $row = [
                'envelope_id' => $envelope->id,
                'seq' => ($last?->seq ?? 0) + 1,
                'event' => $event,
                'actor_type' => $actorType,
                'actor_id' => $actorId,
                'actor_label' => mb_substr((string) $actorLabel, 0, 200),
                'ip' => $req?->ip(),
                'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 500) : null,
                'payload' => $payload ?: null,
                'occurred_at' => Carbon::now('UTC')->format('Y-m-d H:i:s.u'),
                'prev_hash' => $last?->hash ?? self::GENESIS,
            ];
            $row['hash'] = self::hashOf($row);

            return AuditEvent::create($row);
        });
    }

    /** Canonical form: fixed key order, payload keys sorted recursively, UTC microsecond time. */
    public static function hashOf(array $row): string
    {
        $payload = $row['payload'] ?? null;
        if (is_array($payload)) {
            $payload = self::ksortDeep($payload);
        }
        $occurred = $row['occurred_at'] instanceof \DateTimeInterface
            ? Carbon::instance($row['occurred_at'])->utc()->format('Y-m-d H:i:s.u')
            : Carbon::parse($row['occurred_at'], 'UTC')->format('Y-m-d H:i:s.u');
        $canonical = json_encode([
            'envelope_id' => (int) $row['envelope_id'],
            'seq' => (int) $row['seq'],
            'event' => (string) $row['event'],
            'actor_type' => (string) $row['actor_type'],
            'actor_id' => $row['actor_id'] === null ? null : (int) $row['actor_id'],
            'actor_label' => $row['actor_label'],
            'ip' => $row['ip'],
            'user_agent' => $row['user_agent'],
            'payload' => $payload ?: null,
            'occurred_at' => $occurred,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);

        return hash('sha256', $row['prev_hash'].$canonical);
    }

    protected static function ksortDeep(array $a): array
    {
        if (array_is_list($a)) {
            return array_map(fn ($v) => is_array($v) ? self::ksortDeep($v) : $v, $a);
        }
        ksort($a);

        return array_map(fn ($v) => is_array($v) ? self::ksortDeep($v) : $v, $a);
    }

    /** ['ok' => bool, 'events' => n, 'broken_at' => seq|null, 'head' => hash] */
    public function verify(Envelope $envelope): array
    {
        $prev = self::GENESIS;
        $n = 0;
        foreach (AuditEvent::where('envelope_id', $envelope->id)->orderBy('seq')->cursor() as $e) {
            $n++;
            $row = $e->getAttributes();
            $row['payload'] = $e->payload;
            $row['occurred_at'] = $e->getRawOriginal('occurred_at');
            if ((int) $e->seq !== $n || $e->prev_hash !== $prev || self::hashOf($row) !== $e->hash) {
                return ['ok' => false, 'events' => $n, 'broken_at' => (int) $e->seq, 'head' => $prev];
            }
            $prev = $e->hash;
        }

        return ['ok' => $n > 0, 'events' => $n, 'broken_at' => null, 'head' => $prev];
    }

    /** Daily digest over every event of a day (kept in its own append-only table and logged). */
    public function checkpoint(Carbon $day): ?AuditCheckpoint
    {
        if (AuditCheckpoint::whereDate('day', $day->toDateString())->exists()) {
            return null;
        }
        $from = $day->copy()->startOfDay()->format('Y-m-d H:i:s.u');
        $to = $day->copy()->endOfDay()->format('Y-m-d H:i:s.u');
        $prevDigest = AuditCheckpoint::orderByDesc('day')->value('digest') ?? self::GENESIS;
        $ctx = hash_init('sha256');
        hash_update($ctx, $prevDigest);
        $n = 0;
        $lastId = null;
        foreach (AuditEvent::whereBetween('occurred_at', [$from, $to])->orderBy('id')->cursor() as $e) {
            hash_update($ctx, $e->hash);
            $n++;
            $lastId = $e->id;
        }
        $cp = AuditCheckpoint::create(['day' => $day->toDateString(), 'events' => $n, 'last_event_id' => $lastId, 'digest' => hash_final($ctx)]);
        logger()->channel('daily')->info('audit checkpoint', ['day' => $cp->day->toDateString(), 'events' => $n, 'digest' => $cp->digest]);

        return $cp;
    }
}
