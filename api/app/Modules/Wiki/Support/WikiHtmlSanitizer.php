<?php

namespace App\Modules\Wiki\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Mantém só a formatação do editor. O texto é escrito numa empresa e exibido
 * em todas as outras, então nada executável pode passar.
 */
final class WikiHtmlSanitizer
{
    /** Tag permitida => atributos permitidos. */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => ['start'], 'li' => [], 'blockquote' => [],
        'pre' => [], 'code' => [], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'a' => ['href'], 'img' => ['src', 'alt'],
    ];

    /** Descartadas com o conteúdo; as demais não permitidas viram só o texto. */
    private const DROPPED = [
        'script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math', 'head', 'title',
        'textarea', 'select', 'xmp', 'noembed', 'noframes', 'plaintext',
    ];

    public static function clean(?string $html): ?string
    {
        if (blank($html)) {
            return null;
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'.$html.'</body></html>',
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $output = '';

        foreach ($document->getElementsByTagName('body') as $body) {
            $output .= self::children($body);
        }

        return trim($output) === '' ? null : $output;
    }

    private static function children(DOMNode $node): string
    {
        $output = '';

        foreach ($node->childNodes as $child) {
            $output .= self::node($child);
        }

        return $output;
    }

    /** Reescreve o HTML do zero: só sai o que foi reconhecido. */
    private static function node(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return e($node->textContent, false);
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->nodeName);

        if (in_array($tag, self::DROPPED, true)) {
            return '';
        }

        if (! array_key_exists($tag, self::ALLOWED)) {
            return self::children($node);
        }

        $attributes = '';

        foreach (self::ALLOWED[$tag] as $name) {
            $value = trim($node->getAttribute($name));

            if ($value === '' || (in_array($name, ['href', 'src'], true) && ! self::isSafeUrl($value, $name))) {
                continue;
            }

            $attributes .= sprintf(' %s="%s"', $name, e($value));
        }

        if ($tag === 'a') {
            $attributes .= ' target="_blank" rel="noopener noreferrer"';
        }

        if ($tag === 'img' && ! str_contains($attributes, ' src=')) {
            return '';
        }

        return in_array($tag, ['br', 'hr', 'img'], true)
            ? "<{$tag}{$attributes}>"
            : "<{$tag}{$attributes}>".self::children($node)."</{$tag}>";
    }

    private static function isSafeUrl(string $url, string $attribute): bool
    {
        return preg_match($attribute === 'href' ? '#^(https?://|mailto:|tel:)#i' : '#^https://#i', $url) === 1;
    }
}
