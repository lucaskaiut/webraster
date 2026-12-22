<?php

namespace Tests\Unit\Wiki;

use App\Modules\Wiki\Support\WikiHtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WikiHtmlSanitizerTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_cleans(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, WikiHtmlSanitizer::clean($input));
    }

    /**
     * @return array<string, array{0: ?string, 1: ?string}>
     */
    public static function cases(): array
    {
        return [
            'vazio' => ['', null],
            'formatação e acentos' => ['<h2>Ação</h2><p>a <strong>b</strong></p>', '<h2>Ação</h2><p>a <strong>b</strong></p>'],
            'comando com sinais' => ['<pre><code>AT&lt;IMEI&gt;;&amp;1#</code></pre>', '<pre><code>AT&lt;IMEI&gt;;&amp;1#</code></pre>'],
            'script' => ['<p>a</p><script>alert(1)</script>', '<p>a</p>'],
            'script escapado continua texto' => ['<p>&lt;script&gt;</p>', '<p>&lt;script&gt;</p>'],
            'evento' => ['<p onclick="x()">a</p>', '<p>a</p>'],
            'imagem com onerror' => ['<img src="x" onerror="alert(1)">', null],
            'link javascript' => ['<a href="java&#10;script:alert(1)">a</a>', '<a target="_blank" rel="noopener noreferrer">a</a>'],
            'svg' => ['<svg onload="x()"><p>a</p></svg><p>b</p>', '<p>b</p>'],
            'body com evento' => ['<body onload="x()"><div>a</div>', 'a'],
        ];
    }
}
