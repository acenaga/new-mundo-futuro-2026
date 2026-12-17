<?php

use App\Support\Sources\DeveloperResourceExtractor;
use App\Support\Sources\SourceUnavailableException;
use App\Support\Sources\UrlSafety;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    UrlSafety::resolveUsing(fn (string $host): array => ['93.184.216.34']);
});

afterEach(function () {
    UrlSafety::resolveUsing(null);
});

function developerResourcePage(string $body, string $head = ''): string
{
    return '<html><head><title>Tool</title>'.$head.'</head><body><h1>Tool</h1><p>Build, test and deploy developer projects with a generous free plan for every team.</p>'.$body.'</body></html>';
}

function htmlResponse(string $html): PromiseInterface
{
    return Http::response($html, 200, ['Content-Type' => 'text/html']);
}

it('keeps the official page when a research page cannot be downloaded', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://tool.example/' => htmlResponse(developerResourcePage('<a href="/pricing">Pricing</a><a href="/docs">Docs</a>')),
        'https://tool.example/pricing' => Http::response('Not found', 404),
        'https://tool.example/docs' => htmlResponse(developerResourcePage('<p>Free tier documentation and limits.</p>')),
    ]);

    $source = app(DeveloperResourceExtractor::class)->extract('https://tool.example/');

    expect(array_column($source->pages, 'url'))->toBe(['https://tool.example/', 'https://tool.example/docs']);
});

it('ignores fragment and non-web links and resolves relative links against the page path', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://tool.example/product/' => htmlResponse(developerResourcePage(
            '<a href="#pricing">Pricing</a><a href="mailto:free@tool.example">Free</a><a href="javascript:openPlans()">Plans</a><a href="pricing">Pricing</a>',
        )),
        'https://tool.example/product/pricing' => htmlResponse(developerResourcePage('<p>The free plan includes 100 builds.</p>')),
    ]);

    $source = app(DeveloperResourceExtractor::class)->extract('https://tool.example/product/');

    expect(array_column($source->pages, 'url'))->toBe(['https://tool.example/product/', 'https://tool.example/product/pricing']);
});

it('researches the site the official url redirects to', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://tool.example/' => Http::response('', 301, ['Location' => 'https://www.tool.example/']),
        'https://www.tool.example/' => htmlResponse(developerResourcePage('<a href="/pricing">Pricing</a>')),
        'https://www.tool.example/pricing' => htmlResponse(developerResourcePage('<p>The free plan includes 100 builds.</p>')),
    ]);

    $source = app(DeveloperResourceExtractor::class)->extract('https://tool.example/');

    expect($source->canonicalUrl)->toBe('https://www.tool.example/')
        ->and(array_column($source->pages, 'url'))->toBe(['https://www.tool.example/', 'https://www.tool.example/pricing']);
});

it('includes the page structured data in the source text', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://tool.example/' => htmlResponse(developerResourcePage(
            '',
            '<script type="application/ld+json">{"@type":"SoftwareApplication","offers":{"price":"0"}}</script>',
        )),
    ]);

    $source = app(DeveloperResourceExtractor::class)->extract('https://tool.example/');

    expect($source->text())->toContain('Datos estructurados: {"@type":"SoftwareApplication","offers":{"price":"0"}}');
});

it('resolves query-only and uppercase-scheme research links', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://tool.example/product' => htmlResponse(developerResourcePage('<a href="?plan=free">Free plan</a><a href="HTTPS://tool.example/docs">Docs</a>')),
        'https://tool.example/product?plan=free' => htmlResponse(developerResourcePage('<p>The free plan includes 100 builds.</p>')),
        'https://tool.example/docs' => htmlResponse(developerResourcePage('<p>Free tier documentation and limits.</p>')),
    ]);

    $source = app(DeveloperResourceExtractor::class)->extract('https://tool.example/product');

    expect(array_column($source->pages, 'url'))->toBe(['https://tool.example/product', 'https://tool.example/product?plan=free', 'https://tool.example/docs']);
});

it('rejects an official page larger than the limit without reading all of it', function () {
    $pulledBytes = 0;
    Http::preventStrayRequests();
    Http::fake(['https://tool.example/huge' => fn () => endlessResponse('text/html', $pulledBytes)]);

    expect(fn () => app(DeveloperResourceExtractor::class)->extract('https://tool.example/huge'))
        ->toThrow(SourceUnavailableException::class, 'demasiado grande');
    expect($pulledBytes)->toBeLessThan(2_000_000);
});
