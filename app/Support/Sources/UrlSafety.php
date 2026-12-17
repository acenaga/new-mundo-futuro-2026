<?php

namespace App\Support\Sources;

use Closure;
use Illuminate\Support\Str;

/**
 * Guards outbound HTTP requests against internal or private destinations.
 */
class UrlSafety
{
    /** @var list<int> */
    private const array ALLOWED_PORTS = [80, 443];

    /** @var (Closure(string): list<string>)|null */
    private static ?Closure $resolver = null;

    public static function assertAllowed(string $url): void
    {
        self::resolveAllowed($url);
    }

    /**
     * Validate the URL and return the single address the request must connect to.
     *
     * The host is resolved exactly once, so the returned address is the one that
     * passed validation and cannot change through a second DNS lookup.
     */
    public static function resolveAllowed(string $url): string
    {
        $parts = parse_url($url);

        if ($parts === false || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            throw SourceUnavailableException::invalidUrl();
        }

        if (isset($parts['port']) && ! in_array((int) $parts['port'], self::ALLOWED_PORTS, true)) {
            throw SourceUnavailableException::hostNotAllowed();
        }

        $host = strtolower($parts['host']);

        if (in_array($host, ['localhost', 'localhost.localdomain', '0.0.0.0'], true) || Str::endsWith($host, ['.local', '.internal', '.localhost'])) {
            throw SourceUnavailableException::hostNotAllowed();
        }

        $ips = self::resolve($host);

        if ($ips === []) {
            throw SourceUnavailableException::hostNotAllowed();
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw SourceUnavailableException::hostNotAllowed();
            }
        }

        return $ips[0];
    }

    /** @return list<string> */
    public static function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        if (self::$resolver !== null) {
            return (self::$resolver)($host);
        }

        $records = dns_get_record($host, DNS_A | DNS_AAAA) ?: [];

        return array_values(array_unique(array_filter(array_map(
            fn (array $record): ?string => $record['ip'] ?? $record['ipv6'] ?? null,
            $records,
        ))));
    }

    /**
     * Replace DNS resolution, for tests. Pass null to restore real lookups.
     *
     * @param  (Closure(string): list<string>)|null  $resolver
     */
    public static function resolveUsing(?Closure $resolver): void
    {
        self::$resolver = $resolver;
    }

    public static function isAllowed(string $url): bool
    {
        try {
            self::assertAllowed($url);

            return true;
        } catch (SourceUnavailableException) {
            return false;
        }
    }
}
