<?php

use App\Support\Sources\SafeExternalHttpClient;
use App\Support\Sources\SourceUnavailableException;
use App\Support\Sources\UrlSafety;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

afterEach(function () {
    UrlSafety::resolveUsing(null);
});

it('connects to the same address it validated even when dns changes between lookups', function () {
    $answers = [['93.184.216.34'], ['127.0.0.1']];
    UrlSafety::resolveUsing(function (string $host) use (&$answers): array {
        return array_shift($answers) ?? ['127.0.0.1'];
    });
    $pinned = null;
    Http::preventStrayRequests();
    Http::fake(['https://tool.example/' => function (Request $request, array $options) use (&$pinned) {
        $pinned = $options['curl'][CURLOPT_RESOLVE] ?? null;

        return Http::response('<html></html>', 200, ['Content-Type' => 'text/html']);
    }]);

    app(SafeExternalHttpClient::class)->get('https://tool.example/', 'text/html');

    expect($pinned)->toBe(['tool.example:443:93.184.216.34']);
});

it('refuses to connect when the host resolves to a private address', function () {
    UrlSafety::resolveUsing(fn (string $host): array => ['10.0.0.5']);
    Http::preventStrayRequests();

    app(SafeExternalHttpClient::class)->get('https://tool.example/', 'text/html');
})->throws(SourceUnavailableException::class, 'direcciones internas o privadas');

it('resolves a relative redirect location against the current page directory', function () {
    UrlSafety::resolveUsing(fn (string $host): array => ['93.184.216.34']);
    Http::preventStrayRequests();
    Http::fake([
        'https://tool.example/product/page' => Http::response('', 302, ['Location' => 'pricing']),
        'https://tool.example/product/pricing' => Http::response('<html></html>', 200, ['Content-Type' => 'text/html']),
    ]);

    $result = app(SafeExternalHttpClient::class)->fetch('https://tool.example/product/page', 'text/html');

    expect($result['url'])->toBe('https://tool.example/product/pricing');
});
