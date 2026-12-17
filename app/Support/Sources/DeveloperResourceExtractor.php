<?php

namespace App\Support\Sources;

use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;

class DeveloperResourceExtractor
{
    private const int MAX_BODY_BYTES = 1_500_000;

    private const int MAX_TEXT_LENGTH = 45_000;

    private const int MAX_RESEARCH_LINKS = 2;

    /** @var list<string> */
    private const array RESEARCH_KEYWORDS = ['pricing', 'price', 'plans', 'plan', 'billing', 'documentation', 'docs', 'limits', 'free', 'gratis'];

    public function __construct(private readonly SafeExternalHttpClient $http) {}

    public function extract(string $url): DeveloperResourceSource
    {
        UrlSafety::assertAllowed($url);
        $initial = $this->extractPage($url);
        $host = strtolower((string) parse_url($initial['final_url'], PHP_URL_HOST));
        $pages = [[
            'url' => $initial['url'],
            'title' => $initial['title'],
            'text' => $initial['text'],
        ]];

        foreach ($this->researchLinks($initial['html'], $initial['final_url'], $host, [$initial['url'], $initial['final_url']]) as $link) {
            try {
                $page = $this->extractPage($link, $host);
            } catch (SourceUnavailableException) {
                continue;
            }

            if (in_array($page['url'], array_column($pages, 'url'), true)) {
                continue;
            }

            $pages[] = ['url' => $page['url'], 'title' => $page['title'], 'text' => $page['text']];
        }

        return new DeveloperResourceSource($initial['url'], $initial['title'] ?? '', $pages);
    }

    /** @return array{url: string, final_url: string, title: ?string, text: string, html: string} */
    private function extractPage(string $url, ?string $requiredHost = null): array
    {
        ['response' => $response, 'url' => $finalUrl] = $this->http->fetch($url, 'text/html,application/xhtml+xml', $requiredHost);
        $this->assertHtml($response);
        $html = $response->body();

        if (strlen($html) > self::MAX_BODY_BYTES) {
            throw SourceUnavailableException::tooLarge();
        }

        [$document, $xpath] = $this->document($html);
        $canonical = $this->canonicalUrl($xpath, $finalUrl, strtolower((string) parse_url($finalUrl, PHP_URL_HOST)));
        $description = $this->firstMeta($xpath, ['//meta[@name="description"]/@content', '//meta[@property="og:description"]/@content']);
        $structuredData = $this->jsonLd($xpath);
        $text = implode("\n", array_filter([$description, $this->visibleText($document), $structuredData]));

        if (Str::length($text) < 80) {
            throw SourceUnavailableException::noReadableContent();
        }

        return [
            'url' => $canonical,
            'final_url' => $finalUrl,
            'title' => $this->firstMeta($xpath, ['//meta[@property="og:title"]/@content', '//title/text()']),
            'text' => Str::limit($text, self::MAX_TEXT_LENGTH, ''),
            'html' => $html,
        ];
    }

    private function assertHtml(Response $response): void
    {
        if (! $response->successful()) {
            throw SourceUnavailableException::unreachable('El sitio respondió con HTTP '.$response->status().'.');
        }

        if (! Str::startsWith(strtolower((string) $response->header('Content-Type')), ['text/html', 'application/xhtml+xml'])) {
            throw SourceUnavailableException::notHtml();
        }
    }

    /** @return array{0: DOMDocument, 1: DOMXPath} */
    private function document(string $html): array
    {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return [$document, new DOMXPath($document)];
    }

    private function visibleText(DOMDocument $document): string
    {
        $xpath = new DOMXPath($document);
        foreach ($xpath->query('//script|//style|//noscript|//svg|//nav|//footer|//form') ?: [] as $node) {
            $node->parentNode?->removeChild($node);
        }

        return trim((string) preg_replace('/\s+/u', ' ', $document->textContent ?? ''));
    }

    private function jsonLd(DOMXPath $xpath): ?string
    {
        $items = [];
        foreach ($xpath->query('//script[@type="application/ld+json"]') ?: [] as $node) {
            $json = trim($node->textContent ?? '');
            if ($json !== '') {
                $items[] = $json;
            }
        }

        return $items === [] ? null : 'Datos estructurados: '.implode(' ', $items);
    }

    private function canonicalUrl(DOMXPath $xpath, string $fallback, string $host): string
    {
        $href = $this->firstMeta($xpath, ['//link[translate(@rel, "CANONICAL", "canonical")="canonical"]/@href']);
        $candidate = $href === null ? $fallback : SafeExternalHttpClient::absoluteUrl($href, $fallback);

        if (strcasecmp((string) parse_url($candidate, PHP_URL_HOST), $host) !== 0) {
            return $fallback;
        }

        UrlSafety::assertAllowed($candidate);

        return $candidate;
    }

    /**
     * @param  list<string>  $visitedUrls
     * @return list<string>
     */
    private function researchLinks(string $html, string $baseUrl, string $host, array $visitedUrls): array
    {
        [, $xpath] = $this->document($html);
        $links = [];

        foreach ($xpath->query('//a[@href]') ?: [] as $link) {
            $href = trim((string) $link->attributes?->getNamedItem('href')?->nodeValue);
            $label = strtolower($href.' '.trim($link->textContent ?? ''));
            if (! Str::contains($label, self::RESEARCH_KEYWORDS)) {
                continue;
            }

            if ($href === '' || Str::startsWith($href, '#') || $this->hasNonWebScheme($href)) {
                continue;
            }

            $candidate = Str::before(SafeExternalHttpClient::absoluteUrl($href, $baseUrl), '#');
            if (strcasecmp((string) parse_url($candidate, PHP_URL_HOST), $host) !== 0 || in_array($candidate, [...$links, ...$visitedUrls], true)) {
                continue;
            }

            try {
                UrlSafety::assertAllowed($candidate);
            } catch (SourceUnavailableException) {
                continue;
            }

            $links[] = $candidate;
            if (count($links) === self::MAX_RESEARCH_LINKS) {
                break;
            }
        }

        return $links;
    }

    /** @param list<string> $queries */
    private function firstMeta(DOMXPath $xpath, array $queries): ?string
    {
        foreach ($queries as $query) {
            $node = $xpath->query($query)?->item(0);
            $value = trim($node?->nodeValue ?? '');
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * Whether the link uses a scheme other than HTTP(S), such as mailto: or javascript:.
     */
    private function hasNonWebScheme(string $href): bool
    {
        return preg_match('/^[a-z][a-z0-9+.\-]*:/i', $href) === 1 && preg_match('#^https?://#i', $href) !== 1;
    }
}
