<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Event;
use App\Models\Setting;

/** Zaroori dikkatein - dashboard par lal dabba + roz ki report mein */
class Alerts
{
    public static function raise(string $key, string $msg): void
    {
        $all = json_decode(Setting::get('alerts', '{}'), true) ?: [];
        $new = ! isset($all[$key]);
        if ($new) {
            Event::log(null, 'alert', $msg);
        }
        $all[$key] = ['msg' => $msg, 'at' => now()->toIso8601String()];
        Setting::put('alerts', json_encode($all));
        if ($new) {
            self::mail($msg);
        }
    }

    /** Report/alert kis ID se jaye: REPORT_FROM (jaise jiten@headfordcommerce.com), warna pehli cold ID */
    public static function fromEmail(): ?string
    {
        if ($f = trim((string) config('sender.report_from'))) {
            return strtolower($f);
        }

        return (Account::where('status', 'active')->orderBy('id')->first() ?? Account::orderBy('id')->first())?->email;
    }

    /** Nayi dikkat turant email par (sirf REPORT_FROM set ho tab - cold ID se alert kabhi nahi) */
    private static function mail(string $msg): void
    {
        $from = trim((string) config('sender.report_from'));
        if (! $from || ! config('sender.report_email')) {
            return;
        }
        try {
            app(GmailClient::class)->send(strtolower($from), Mime::build(['from' => strtolower($from), 'from_name' => 'HeadFord Sender', 'to' => config('sender.report_email'),
                'subject' => 'Sender alert: '.mb_substr($msg, 0, 80), 'body' => $msg."\n\nDashboard: ".rtrim((string) config('app.url'), '/').'/', 'msgid' => Mime::msgId(strtolower($from))]));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('alert email nahi gaya', ['e' => $e->getMessage()]);
        }
    }

    public static function clear(string $key): void
    {
        $all = json_decode(Setting::get('alerts', '{}'), true) ?: [];
        unset($all[$key]);
        Setting::put('alerts', json_encode($all));
    }

    public static function all(): array
    {
        return json_decode(Setting::get('alerts', '{}'), true) ?: [];
    }
}
