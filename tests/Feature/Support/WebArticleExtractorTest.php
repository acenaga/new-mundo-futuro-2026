<?php

use App\Support\Sources\SourceUnavailableException;
use App\Support\Sources\UrlSafety;
use App\Support\Sources\WebArticleExtractor;
use Illuminate\Support\Facades\Http;

function sampleArticleHtml(string $wrapper = 'article'): string
{
    $paragraphs = str_repeat('<p>Vite+ is a single CLI called vp that wraps Vite, Rolldown and Vitest into one toolchain.</p>', 6);

    return <<<HTML
    <!doctype html>
    <html lang="en">
    <head>
        <title>Fallback Title | Site</title>
        <meta property="og:title" content="Laravel Starter Kits Now Ship with Vite+">
        <meta name="author" content="Paul Redmond">
        <meta property="og:site_name" content="Laravel News">
        <meta property="article:published_time" content="2026-08-28T12:50:00-04:00">
        <link rel="canonical" href="https://laravel-news.com/laravel-starter-kits-vite-plus">
        <script>window.tracking = true;</script>
    </head>
    <body>
        <nav><a href="/">Home</a> Navigation noise</nav>
        <{$wrapper}>
            <h1>Laravel Starter Kits Now Ship with Vite+</h1>
            {$paragraphs}
            <aside>Sponsored noise</aside>
        </{$wrapper}>
        <footer>Footer noise</footer>
    </body>
    </html>
    HTML;
}

it('extracts metadata and article text from an html page', function () {
    Http::fake([
        'https://laravel-news.com/*' => Http::response(sampleArticleHtml(), 200, ['Content-Type' => 'text/html; charset=UTF-8']),
    ]);

    $source = (new WebArticleExtractor)->extract('https://laravel-news.com/laravel-starter-kits-vite-plus?utm=x');

    expect($source->url)->toBe('https://laravel-news.com/laravel-starter-kits-vite-plus')
        ->and($source->title)->toBe('Laravel Starter Kits Now Ship with Vite+')
        ->and($source->author)->toBe('Paul Redmond')
        ->and($source->site)->toBe('Laravel News')
        ->and($source->publishedAt?->toIso8601String())->toBe('2026-08-28T12:50:00-04:00')
        ->and($source->text)->toContain('Vite+ is a single CLI called vp')
        ->and($source->text)->not->toContain('Navigation noise')
        ->and($source->text)->not->toContain('Footer noise')
        ->and($source->text)->not->toContain('Sponsored noise')
        ->and($source->text)->not->toContain('window.tracking');
});

it('prefers the json-ld author name over an author url in meta tags', function () {
    $paragraphs = str_repeat('<p>Vite+ is a single CLI called vp that wraps Vite, Rolldown and Vitest into one toolchain.</p>', 6);

    Http::fake([
        'https://laravel-news.com/*' => Http::response(<<<HTML
        <html><head>
            <title>Laravel Starter Kits Now Ship with Vite+</title>
            <meta property="article:author" content="https://laravel-news.com/@paulredmond"/>
            <script type="application/ld+json">{"@context":"https://schema.org","@type":"NewsArticle","headline":"Laravel Starter Kits Now Ship with Vite+","author":{"@type":"Person","name":"Paul Redmond","url":"https://laravel-news.com/@paulredmond"},"datePublished":"2026-08-28T12:50:00-04:00","publisher":{"@type":"Organization","name":"Laravel News"}}</script>
        </head><body><article>{$paragraphs}</article></body></html>
        HTML, 200, ['Content-Type' => 'text/html']),
    ]);

    $source = (new WebArticleExtractor)->extract('https://laravel-news.com/laravel-starter-kits-vite-plus');

    expect($source->author)->toBe('Paul Redmond')
        ->and($source->site)->toBe('Laravel News')
        ->and($source->publishedAt?->toIso8601String())->toBe('2026-08-28T12:50:00-04:00');
});

it('collects the content images of the article as absolute urls', function () {
    $paragraphs = str_repeat('<p>Vite+ is a single CLI called vp that wraps Vite, Rolldown and Vitest into one toolchain.</p>', 6);

    Http::fake([
        'https://laravel-news.com/*' => Http::response(<<<HTML
        <html><head><title>Post</title></head><body>
        <article>
            <img src="https://picperf.io/https://laravelnews.s3.amazonaws.com/images/vite-plus.png" alt="Vite+ announcement">
            <figure><img src="/images/inline.jpg" alt="Inline screenshot"></figure>
            <img data-src="https://cdn.example.com/lazy.png" src="data:image/gif;base64,R0lGOD" alt="Lazy loaded">
            <img src="/icons/avatar.png" width="48" height="48" alt="Avatar">
            <img src="/logo.svg" alt="Logo">
            <img src="https://picperf.io/https://laravelnews.s3.amazonaws.com/images/vite-plus.png" alt="Duplicate">
            {$paragraphs}
        </article>
        </body></html>
        HTML, 200, ['Content-Type' => 'text/html']),
    ]);

    $source = (new WebArticleExtractor)->extract('https://laravel-news.com/posts/laravel-starter-kits-vite-plus');

    expect(array_map(fn ($image) => $image->url, $source->images))->toBe([
        'https://picperf.io/https://laravelnews.s3.amazonaws.com/images/vite-plus.png',
        'https://laravel-news.com/images/inline.jpg',
        'https://cdn.example.com/lazy.png',
    ])
        ->and($source->images[1]->alt)->toBe('Inline screenshot');
});

it('falls back to the main element when there is no article element', function () {
    Http::fake([
        'https://example.com/*' => Http::response(sampleArticleHtml('main'), 200, ['Content-Type' => 'text/html']),
    ]);

    $source = (new WebArticleExtractor)->extract('https://example.com/post');

    expect($source->text)->toContain('Vite+ is a single CLI called vp');
});

it('throws when the page cannot be downloaded', function () {
    Http::fake([
        'https://example.com/*' => Http::response('Not found', 404),
    ]);

    (new WebArticleExtractor)->extract('https://example.com/missing');
})->throws(SourceUnavailableException::class, 'No se pudo descargar la página');

it('throws when the response is not html', function () {
    Http::fake([
        'https://example.com/*' => Http::response('{"ok":true}', 200, ['Content-Type' => 'application/json']),
    ]);

    (new WebArticleExtractor)->extract('https://example.com/api');
})->throws(SourceUnavailableException::class, 'no devolvió una página HTML');

it('throws when there is no readable content', function () {
    Http::fake([
        'https://example.com/*' => Http::response('<html><body><article><p>Too short</p></article></body></html>', 200, ['Content-Type' => 'text/html']),
    ]);

    (new WebArticleExtractor)->extract('https://example.com/empty');
})->throws(SourceUnavailableException::class, 'No se encontró contenido legible');

it('rejects urls that point to internal hosts', function (string $url) {
    Http::fake();

    try {
        (new WebArticleExtractor)->extract($url);
    } catch (SourceUnavailableException $exception) {
        Http::assertNothingSent();

        expect($exception->getMessage())->toContain('internas o privadas');

        return;
    }

    $this->fail('Expected SourceUnavailableException to be thrown.');
})->with([
    'http://localhost/admin',
    'http://127.0.0.1:8000/',
    'http://10.0.0.5/secret',
    'http://192.168.1.1/',
    'http://app.internal/',
]);

it('rejects urls with unsupported schemes', function () {
    Http::fake();

    (new WebArticleExtractor)->extract('ftp://example.com/file');
})->throws(SourceUnavailableException::class, 'La URL no es válida');

it('rejects redirects to internal destinations without requesting them', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://example.com/*' => Http::response('', 302, ['Location' => 'http://127.0.0.1/admin']),
    ]);

    try {
        (new WebArticleExtractor)->extract('https://example.com/article');
    } catch (SourceUnavailableException $exception) {
        expect($exception->getMessage())->toContain('internas o privadas');
        Http::assertSentCount(1);

        return;
    }

    $this->fail('Expected SourceUnavailableException to be thrown.');
});

function articleWithBody(string $images, string $head = ''): string
{
    $paragraphs = str_repeat('<p>Vite+ is a single CLI called vp that wraps Vite, Rolldown and Vitest into one toolchain.</p>', 6);

    return "<html><head><title>Post</title>{$head}</head><body><article>{$images}{$paragraphs}</article></body></html>";
}

describe('urls after redirects and relative images', function () {
    beforeEach(function () {
        UrlSafety::resolveUsing(fn (string $host): array => ['93.184.216.34']);
        Http::preventStrayRequests();
    });

    afterEach(function () {
        UrlSafety::resolveUsing(null);
    });

    it('uses the url that answered after redirects as source and image base', function () {
        Http::fake([
            'https://short.example/abc' => Http::response('', 301, ['Location' => 'https://blog.example/posts/vite-plus/']),
            'https://blog.example/posts/vite-plus/' => Http::response(articleWithBody('<img src="cover.png" alt="Cover">'), 200, ['Content-Type' => 'text/html']),
        ]);

        $source = (new WebArticleExtractor)->extract('https://short.example/abc');

        expect($source->url)->toBe('https://blog.example/posts/vite-plus/')
            ->and($source->images[0]->url)->toBe('https://blog.example/posts/vite-plus/cover.png');
    });

    it('resolves query-only image urls against the page path', function () {
        Http::fake([
            'https://blog.example/posts/vite-plus' => Http::response(articleWithBody('<img src="?image=cover" alt="Cover">'), 200, ['Content-Type' => 'text/html']),
        ]);

        $source = (new WebArticleExtractor)->extract('https://blog.example/posts/vite-plus');

        expect($source->images[0]->url)->toBe('https://blog.example/posts/vite-plus?image=cover');
    });

    it('prefers the largest srcset candidate and the lazy source over a placeholder', function () {
        Http::fake([
            'https://blog.example/post' => Http::response(articleWithBody(
                '<img srcset="/c/w_320,h_200/small.png 320w, /c/w_1200,h_750/large.png 1200w, /c/w_640,h_400/medium.png 640w" alt="Responsive">'
                .'<img src="/placeholder.png" data-src="/real.png" alt="Lazy">',
            ), 200, ['Content-Type' => 'text/html']),
        ]);

        $source = (new WebArticleExtractor)->extract('https://blog.example/post');

        expect(array_map(fn ($image) => $image->url, $source->images))->toBe([
            'https://blog.example/c/w_1200,h_750/large.png',
            'https://blog.example/real.png',
        ]);
    });

    it('ignores a canonical url on another host', function () {
        Http::fake([
            'https://blog.example/post' => Http::response(articleWithBody('', '<link rel="canonical" href="https://other.example/post">'), 200, ['Content-Type' => 'text/html']),
        ]);

        $source = (new WebArticleExtractor)->extract('https://blog.example/post');

        expect($source->url)->toBe('https://blog.example/post');
    });

    it('keeps a canonical url on the same site', function () {
        Http::fake([
            'https://blog.example/post?utm_source=feed' => Http::response(articleWithBody('', '<link rel="canonical" href="https://www.blog.example/post">'), 200, ['Content-Type' => 'text/html']),
        ]);

        $source = (new WebArticleExtractor)->extract('https://blog.example/post?utm_source=feed');

        expect($source->url)->toBe('https://www.blog.example/post');
    });
});

it('rejects an article page larger than the limit without reading all of it', function () {
    UrlSafety::resolveUsing(fn (string $host): array => ['93.184.216.34']);
    $pulledBytes = 0;
    Http::preventStrayRequests();
    Http::fake(['https://blog.example/huge' => fn () => endlessResponse('text/html', $pulledBytes)]);

    expect(fn () => (new WebArticleExtractor)->extract('https://blog.example/huge'))
        ->toThrow(SourceUnavailableException::class, 'demasiado grande');
    expect($pulledBytes)->toBeLessThan(WebArticleExtractor::MAX_BYTES + 65_536);

    UrlSafety::resolveUsing(null);
});
