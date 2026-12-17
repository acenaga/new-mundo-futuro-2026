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

it('stops reading a body as soon as it exceeds the size limit', function () {
    UrlSafety::resolveUsing(fn (string $host): array => ['93.184.216.34']);
    $pulledBytes = 0;
    Http::preventStrayRequests();
    Http::fake(['https://tool.example/huge' => fn () => endlessResponse('text/html', $pulledBytes)]);

    expect(fn () => app(SafeExternalHttpClient::class)->get('https://tool.example/huge', 'text/html', maxBytes: 10_000))
        ->toThrow(SourceUnavailableException::class, 'demasiado grande');
    expect($pulledBytes)->toBeLessThan(10_000 + 65_536);
});

it('returns the whole body when it fits in the size limit', function () {
    UrlSafety::resolveUsing(fn (string $host): array => ['93.184.216.34']);
    Http::preventStrayRequests();
    Http::fake(['https://tool.example/page' => Http::response(str_repeat('b', 10_000), 200, ['Content-Type' => 'text/html'])]);

    $response = app(SafeExternalHttpClient::class)->get('https://tool.example/page', 'text/html', maxBytes: 10_000);

    expect($response->body())->toBe(str_repeat('b', 10_000))
        ->and($response->header('Content-Type'))->toBe('text/html');
});

it('aborts the transfer when the announced or downloaded size exceeds the limit', function () {
    UrlSafety::resolveUsing(fn (string $host): array => ['93.184.216.34']);
    $progress = null;
    Http::preventStrayRequests();
    Http::fake(['https://tool.example/page' => function (Request $request, array $options) use (&$progress) {
        $progress = $options['progress'] ?? null;

        return Http::response('<html></html>', 200, ['Content-Type' => 'text/html']);
    }]);

    app(SafeExternalHttpClient::class)->get('https://tool.example/page', 'text/html', maxBytes: 1_000);

    expect($progress)->toBeCallable()
        ->and($progress(1_001, 0, 0, 0))->toBeTrue()
        ->and($progress(0, 1_001, 0, 0))->toBeTrue()
        ->and($progress(1_000, 1_000, 0, 0))->toBeFalse();
});

it('asks for uncompressed content so the size limit counts the real bytes', function () {
    UrlSafety::resolveUsing(fn (string $host): array => ['93.184.216.34']);
    $sent = null;
    Http::preventStrayRequests();
    Http::fake(['https://tool.example/page' => function (Request $request, array $options) use (&$sent) {
        $sent = ['accept_encoding' => $request->header('Accept-Encoding'), 'decode_content' => $options['decode_content'] ?? null];

        return Http::response('<html></html>', 200, ['Content-Type' => 'text/html']);
    }]);

    app(SafeExternalHttpClient::class)->get('https://tool.example/page', 'text/html');

    expect($sent)->toBe(['accept_encoding' => ['identity'], 'decode_content' => false]);
});
