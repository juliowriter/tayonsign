<?php

namespace App\Support;

use App\Models\AuditEvent;

/** Human-readable descriptions of audit events (UI, certificate, verify page). */
class AuditText
{
    public function label(string $event): string
    {
        return match ($event) {
            'envelope_created' => __('Envelope created'),
            'document_added' => __('Document added'),
            'document_removed' => __('Document removed'),
            'sender_verified' => __('Sender email verified'),
            'envelope_sent' => __('Sent for signature'),
            'held_for_review' => __('Held for review'),
            'released' => __('Released after review'),
            'invitation_sent' => __('Invitation emailed'),
            'reminder_sent' => __('Reminder emailed'),
            'link_reissued' => __('Signing link re-sent'),
            'document_viewed' => __('Document opened'),
            'otp_sent' => __('Access code emailed'),
            'otp_verified' => __('Access code verified'),
            'otp_failed' => __('Wrong access code'),
            'consent_given' => __('Agreed to use electronic records and signatures'),
            'signature_adopted' => __('Signature adopted'),
            'initials_adopted' => __('Initials adopted'),
            'signed' => __('Signed'),
            'declined' => __('Declined to sign'),
            'voided' => __('Voided by the sender'),
            'expired' => __('Expired'),
            'completed' => __('All parties signed'),
            'sealed' => __('Sealed and time-stamped'),
            'completion_emailed' => __('Completed copy emailed'),
            'downloaded' => __('Downloaded'),
            'copy_link_sent' => __('Download link emailed'),
            'cc_notified' => __('Copy recipient notified'),
            'delete_requested' => __('Deletion requested'),
            'retention_notice' => __('Deletion notice emailed'),
            'purged' => __('Files deleted (record kept)'),
            'admin_access' => __('Opened by an administrator'),
            'tayon_pushed' => __('Saved to Tayon CRM'),
            'abuse_reported' => __('Reported as abuse'),
            default => $event,
        };
    }

    /** One line of detail for an event (no secrets, no full emails of third parties). */
    public function detail(AuditEvent $e): string
    {
        $p = $e->payload ?? [];

        return match ($e->event) {
            'document_added' => ($p['name'] ?? '').(isset($p['sha256']) ? ' · SHA-256 '.substr($p['sha256'], 0, 16).'…' : ''),
            'envelope_sent' => __(':n signer(s), :f field(s), :r routing', ['n' => $p['signers'] ?? 0, 'f' => $p['fields'] ?? 0, 'r' => $p['routing'] ?? '']),
            'invitation_sent', 'reminder_sent', 'link_reissued', 'cc_notified', 'otp_sent' => (string) ($p['to'] ?? ''),
            'consent_given' => __('Disclosure v:v (:l) · SHA-256 :h', ['v' => $p['disclosure_version'] ?? '?', 'l' => $p['locale'] ?? '', 'h' => substr($p['disclosure_sha256'] ?? '', 0, 16).'…']),
            'signature_adopted', 'initials_adopted' => __('Method: :m', ['m' => $p['method'] ?? '']).(isset($p['sha256']) ? ' · SHA-256 '.substr($p['sha256'], 0, 16).'…' : ''),
            'signed' => __(':n field(s) completed', ['n' => $p['fields'] ?? 0]),
            'declined', 'voided' => (string) ($p['reason'] ?? ''),
            'document_viewed' => isset($p['sha256']) ? 'SHA-256 '.substr($p['sha256'], 0, 16).'…' : '',
            'completed', 'sealed' => isset($p['final_sha256']) ? 'SHA-256 '.substr($p['final_sha256'], 0, 16).'…'.(isset($p['timestamp']) ? ' · TSA '.$p['timestamp'] : '') : '',
            'downloaded' => (string) ($p['file'] ?? ''),
            'admin_access' => (string) ($p['reason'] ?? ''),
            default => '',
        };
    }
}
