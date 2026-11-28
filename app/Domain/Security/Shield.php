<?php

namespace App\Domain\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Kuyoto Shield — a small web application firewall in front of every request.
 *  • Blocks known attack patterns in the URL (SQL injection, XSS, path traversal, .env/.git/wp-admin probes)
 *  • Blocks hacking tools by user-agent (sqlmap, nikto, nmap…)
 *  • Auto-bans an IP after repeated hits (default 5 hits in 10 min → 60 min ban)
 *  • Owner block list (IPs / ranges) from Superadmin → Security
 * Everything is cache-only on the happy path: no DB query for normal visitors.
 */
class Shield
{
    private const PATTERNS = [
        'sqli' => '/(\bunion\b[\s\/\*\+]+(all[\s\/\*\+]+)?select\b|\bselect\b.+\bfrom\b.+\binformation_schema\b|\b(sleep|benchmark|pg_sleep)\s*\(|\'\s*(or|and)\s+\'?\d+\'?\s*=\s*\'?\d|;\s*(drop|truncate|alter)\s+table|\bwaitfor\s+delay\b|0x[0-9a-f]{16,})/i',
        'xss' => '/(<\s*script|javascript\s*:|<\s*iframe|\bon(error|load|mouseover)\s*=|<\s*svg[^>]*on\w+\s*=|document\.cookie)/i',
        'traversal' => '/(\.\.[\/\\\\]|%2e%2e(%2f|%5c|\/)|\/etc\/passwd|c:\\\\windows|php:\/\/|file:\/\/|expect:\/\/|data:\/\/text)/i',
        'probe' => '#(^|/)(\.env|\.git|\.svn|\.htaccess|\.DS_Store|wp-admin|wp-login\.php|wp-content|xmlrpc\.php|phpmyadmin|pma|adminer\.php|server-status|vendor/phpunit|cgi-bin|\.aws|config\.php|shell\.php|eval-stdin\.php)(/|$|\?)#i',
    ];

    private const BAD_UA = '/(sqlmap|nikto|nmap|masscan|zgrab|acunetix|nessus|openvas|wpscan|dirbuster|gobuster|ffuf|nuclei|havij|w3af|hydra|python-requests\/2\.[0-9]+\.0 \(probe\))/i';

    public function enabled(): bool
    {
        return (bool) setting('security.shield', true);
    }

    public function banned(string $ip): bool
    {
        return Cache::has('shield.ban.'.$ip) || $this->listed($ip);
    }

    /** Returns the attack type or null. */
    public function inspect(Request $r): ?string
    {
        $ua = (string) $r->userAgent();
        if ($ua !== '' && preg_match(self::BAD_UA, $ua)) {
            return 'scanner';
        }
        $target = rawurldecode($r->getRequestUri());
        $target = rawurldecode($target); // double-encoded tricks
        foreach (self::PATTERNS as $type => $re) {
            if (preg_match($re, $target)) {
                return $type;
            }
        }

        return null;
    }

    /** Count a hit; ban when over the limit. */
    public function strike(Request $r, string $type): void
    {
        $ip = (string) $r->ip();
        if (in_array($ip, array_map('trim', (array) setting('security.ip_allowlist', [])), true)) {
            $this->log($type, $r, ['allowlisted' => true]);

            return;
        }
        $key = 'shield.hits.'.$ip;
        Cache::add($key, 0, now()->addMinutes(10));
        $n = (int) Cache::increment($key);
        $this->log($type, $r, ['n' => $n]);
        $limit = (int) setting('security.ban_after_hits', 5);
        if ($type === 'scanner' || $n >= $limit) {
            $this->ban($ip, (int) setting('security.ban_minutes', 60), $type);
        }
    }

    public function ban(string $ip, int $minutes, string $reason = 'manual'): void
    {
        Cache::put('shield.ban.'.$ip, $reason, now()->addMinutes(max(1, $minutes)));
        $list = Cache::get('shield.banned', []);
        $list[$ip] = ['reason' => $reason, 'until' => now()->addMinutes($minutes)->toDateTimeString()];
        Cache::put('shield.banned', array_slice($list, -500, null, true), now()->addDays(2));
        $this->log('ip_banned', null, ['ip' => $ip, 'reason' => $reason, 'minutes' => $minutes], $ip);
    }

    public function unban(string $ip): void
    {
        Cache::forget('shield.ban.'.$ip);
        Cache::forget('shield.hits.'.$ip);
        $list = Cache::get('shield.banned', []);
        unset($list[$ip]);
        Cache::put('shield.banned', $list, now()->addDays(2));
    }

    public function bannedList(): array
    {
        return collect(Cache::get('shield.banned', []))->filter(fn ($v, $ip) => Cache::has('shield.ban.'.$ip))->all();
    }

    public function log(string $type, ?Request $r, array $meta = [], ?string $ip = null, ?object $actor = null): void
    {
        rescue(fn () => DB::table('security_events')->insert(['type' => $type, 'ip' => $ip ?? $r?->ip(), 'path' => $r ? mb_substr($r->getRequestUri(), 0, 300) : null,
            'actor_type' => $actor?->getMorphClass(), 'actor_id' => $actor?->getKey(),
            'meta' => json_encode($meta + ($r ? ['ua' => mb_substr((string) $r->userAgent(), 0, 160)] : [])), 'created_at' => now()]), null, false);
    }

    /** Owner's IP block list: single IPs or CIDR ranges (IPv4). */
    private function listed(string $ip): bool
    {
        $list = (array) setting('security.ip_blocklist', []);
        foreach ($list as $rule) {
            $rule = trim((string) $rule);
            if ($rule === '') {
                continue;
            }
            if ($rule === $ip) {
                return true;
            }
            if (str_contains($rule, '/') && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                [$net, $bits] = explode('/', $rule, 2);
                $mask = -1 << (32 - (int) $bits);
                if ((ip2long($ip) & $mask) === (ip2long($net) & $mask)) {
                    return true;
                }
            }
        }

        return false;
    }
}
