<?php

namespace App\Support\Sources;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SafeExternalHttpClient
{
    public const int MAX_REDIRECTS = 5;

    public function get(string $url, string $accept, ?string $requiredHost = null): Response
    {
        return $this->fetch($url, $accept, $requiredHost)['response'];
    }

    /**
     * Download the URL following safe redirects, and report the URL that answered.
     *
     * @return array{response: Response, url: string}
     */
    public function fetch(string $url, string $accept, ?string $requiredHost = null): array
    {
        for ($redirects = 0; $redirects <= self::MAX_REDIRECTS; $redirects++) {
            $ip = UrlSafety::resolveAllowed($url);
            $parts = parse_url($url);
            $host = (string) $parts['host'];

            if ($requiredHost !== null && strcasecmp($host, $requiredHost) !== 0) {
                throw SourceUnavailableException::unreachable('La página redirigió fuera del sitio oficial.');
            }
            $options = ['allow_redirects' => false];

            if (! defined('CURLOPT_RESOLVE')) {
                throw SourceUnavailableException::unreachable('No se puede fijar la dirección validada sin la extensión cURL.');
            }

            $port = $parts['port'] ?? (strtolower((string) $parts['scheme']) === 'https' ? 443 : 80);
            $address = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? "[{$ip}]" : $ip;
            $options['curl'] = [CURLOPT_RESOLVE => ["{$host}:{$port}:{$address}"]];

            try {
                $response = Http::withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; MundoFuturoBot/1.0; +https://mundofuturo.ca)',
                    'Accept' => $accept,
                ])->timeout(15)->connectTimeout(5)->withOptions($options)->get($url);
            } catch (\Throwable $exception) {
                throw SourceUnavailableException::unreachable($exception->getMessage());
            }

            if (! $response->redirect()) {
                return ['response' => $response, 'url' => $url];
            }

            $location = $response->header('Location');

            if (! is_string($location) || $location === '') {
                throw SourceUnavailableException::unreachable('La redirección no indicó un destino.');
            }

            $url = self::absoluteUrl($location, $url);
        }

        throw SourceUnavailableException::unreachable('La página redirige demasiadas veces.');
    }

    /**
     * Resolve a link or redirect target against the URL of the page that contains it.
     */
    public static function absoluteUrl(string $href, string $baseUrl): string
    {
        if (preg_match('#^(https?)://#i', $href, $scheme) === 1) {
            return strtolower($scheme[1]).substr($href, strlen($scheme[1]));
        }

        $base = parse_url($baseUrl);
        $origin = $base['scheme'].'://'.$base['host'].(isset($base['port']) ? ':'.$base['port'] : '');
        $path = $base['path'] ?? '/';

        if (Str::startsWith($href, '//')) {
            return $base['scheme'].':'.$href;
        }

        if (Str::startsWith($href, '/')) {
            return $origin.$href;
        }

        if (Str::startsWith($href, '?')) {
            return $origin.$path.$href;
        }

        $directory = Str::endsWith($path, '/') ? $path : Str::beforeLast($path, '/').'/';

        return $origin.$directory.$href;
    }
}
