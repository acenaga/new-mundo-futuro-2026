<?php

namespace App\Support\Sources;

use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SafeExternalHttpClient
{
    public const int MAX_REDIRECTS = 5;

    /**
     * Largest body accepted when the caller does not set its own limit.
     */
    public const int DEFAULT_MAX_BYTES = 10_000_000;

    private const int READ_CHUNK_BYTES = 8_192;

    public function get(string $url, string $accept, ?string $requiredHost = null, int $maxBytes = self::DEFAULT_MAX_BYTES): Response
    {
        return $this->fetch($url, $accept, $requiredHost, $maxBytes)['response'];
    }

    /**
     * Download the URL following safe redirects, and report the URL that answered.
     *
     * The body never grows past $maxBytes: the transfer is aborted as soon as the announced
     * or downloaded size exceeds it, and the body is read in bounded chunks.
     *
     * @return array{response: Response, url: string}
     */
    public function fetch(string $url, string $accept, ?string $requiredHost = null, int $maxBytes = self::DEFAULT_MAX_BYTES): array
    {
        for ($redirects = 0; $redirects <= self::MAX_REDIRECTS; $redirects++) {
            $ip = UrlSafety::resolveAllowed($url);
            $parts = parse_url($url);
            $host = (string) $parts['host'];

            if ($requiredHost !== null && strcasecmp($host, $requiredHost) !== 0) {
                throw SourceUnavailableException::unreachable('La página redirigió fuera del sitio oficial.');
            }
            // Uncompressed bodies keep the size limit honest: a small gzip body cannot inflate past it.
            $options = ['allow_redirects' => false, 'decode_content' => false];

            if (! defined('CURLOPT_RESOLVE')) {
                throw SourceUnavailableException::unreachable('No se puede fijar la dirección validada sin la extensión cURL.');
            }

            $port = $parts['port'] ?? (strtolower((string) $parts['scheme']) === 'https' ? 443 : 80);
            $address = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? "[{$ip}]" : $ip;
            $options['curl'] = [CURLOPT_RESOLVE => ["{$host}:{$port}:{$address}"]];
            $exceededLimit = false;
            $options['progress'] = function (int $expectedBytes, int $downloadedBytes) use ($maxBytes, &$exceededLimit): bool {
                $exceededLimit = $expectedBytes > $maxBytes || $downloadedBytes > $maxBytes;

                return $exceededLimit;
            };

            try {
                $response = Http::withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; MundoFuturoBot/1.0; +https://mundofuturo.ca)',
                    'Accept' => $accept,
                    'Accept-Encoding' => 'identity',
                ])->timeout(15)->connectTimeout(5)->withOptions($options)->get($url);
            } catch (\Throwable $exception) {
                if ($exceededLimit) {
                    throw SourceUnavailableException::tooLarge();
                }

                throw SourceUnavailableException::unreachable($exception->getMessage());
            }

            if (! $response->redirect()) {
                return ['response' => $this->limitBody($response, $maxBytes), 'url' => $url];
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
     * Read the body in chunks and refuse it once it grows past the limit.
     */
    private function limitBody(Response $response, int $maxBytes): Response
    {
        $psrResponse = $response->toPsrResponse();
        $stream = $psrResponse->getBody();
        $content = '';

        while (! $stream->eof()) {
            $chunk = $stream->read(self::READ_CHUNK_BYTES);

            if ($chunk === '') {
                break;
            }

            $content .= $chunk;

            if (strlen($content) > $maxBytes) {
                $stream->close();

                throw SourceUnavailableException::tooLarge();
            }
        }

        return new Response($psrResponse->withBody(Utils::streamFor($content)));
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
