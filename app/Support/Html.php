<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Writing from Summernote is shown to everyone, so only the tags below survive. Everything else is unwrapped
 * (its words stay) or dropped, and every attribute not named here goes, including scripts hidden in links.
 * Our own pictures are kept as "uploads/..." so posts still work when the site moves to another address.
 */
class Html
{
    private const TAGS = ['p' => [], 'br' => [], 'hr' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'strong' => [], 'em' => [], 'u' => [], 's' => [], 'sub' => [], 'sup' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'a' => ['href'], 'img' => ['src', 'alt'], 'iframe' => ['src'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'td' => ['colspan', 'rowspan'], 'th' => ['colspan', 'rowspan']];
    private const SAME = ['b' => 'strong', 'i' => 'em', 'strike' => 's', 'del' => 's', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'div' => 'p'];
    private const DROP = ['script', 'style', 'noscript', 'template', 'svg', 'math', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'title', 'head', 'xmp', 'plaintext', 'noembed', 'noframes'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        $in = self::read($html);
        $out = new DOMDocument('1.0', 'UTF-8');
        $root = $out->appendChild($out->createElement('div'));
        self::copy($in->getElementById('amka-root') ?? $in->documentElement, $root, $out);

        $done = trim(implode('', array_map(fn ($n) => $out->saveHTML($n), iterator_to_array($root->childNodes))));

        // Empty lines left at the end by the writing box
        return preg_replace('#(?:\s|&nbsp;|<br>|<p>(?:\s|&nbsp;|<br>)*</p>)+$#', '', $done);
    }

    /** Back into the writing box */
    public static function edit(string $html): string
    {
        return str_replace('src="uploads/', 'src="' . e(rtrim(asset(''), '/')) . '/uploads/', $html);
    }

    /** Ready for the page: full picture addresses, lazy loading, safe outside links */
    public static function show(string $html): string
    {
        return str_replace(['<img ', 'src="uploads/', '<table>', '</table>'], ['<img loading="lazy" ', 'src="' . e(rtrim(asset(''), '/')) . '/uploads/', '<div class="scroll"><table>', '</table></div>'],
            preg_replace(['#<a href="(https?://[^"]*)">#', '#<iframe src="([^"]*)"></iframe>#'], ['<a href="$1" rel="noopener nofollow">', '<div class="video"><iframe src="$1" title="Video" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>'], $html));
    }

    /** For email programs, which ignore style sheets and can't play videos */
    public static function mail(string $html): string
    {
        $look = ['p' => 'margin:0 0 16px', 'h2' => 'margin:28px 0 12px;font-size:23px;line-height:1.3', 'h3' => 'margin:24px 0 10px;font-size:19px;line-height:1.3', 'h4' => 'margin:20px 0 8px;font-size:17px', 'ul' => 'margin:0 0 16px;padding-left:22px', 'ol' => 'margin:0 0 16px;padding-left:22px',
            'li' => 'margin:0 0 6px', 'blockquote' => 'margin:0 0 16px;padding:16px 18px;background:#f2eaf6;font-weight:bold', 'a' => 'color:#8042a3', 'img' => 'max-width:100%;height:auto;border:0', 'table' => 'border-collapse:collapse;margin:0 0 16px', 'td' => 'border:1px solid #e3dbe8;padding:8px 10px', 'th' => 'border:1px solid #e3dbe8;padding:8px 10px;text-align:left', 'hr' => 'border:0;border-top:3px solid #51bdaf;margin:24px 0'];
        $html = preg_replace_callback('#<iframe src="https://(?:www\.youtube-nocookie\.com/embed/([\w-]+)|player\.vimeo\.com/video/(\d+))[^"]*"></iframe>#',
            fn ($m) => '<p><a href="' . (($m[1] ?? '') !== '' ? "https://youtu.be/{$m[1]}" : "https://vimeo.com/{$m[2]}") . '">Watch the video</a></p>', self::edit($html));

        return preg_replace_callback('#<(' . implode('|', array_keys($look)) . ')((?:\s[^>]*)?)>#', function ($m) use ($look) {
            $align = preg_match('/class="(center|right)"/', $m[2], $a) ? ';text-align:' . $a[1] : '';

            return "<{$m[1]}" . preg_replace('/\sclass="[^"]*"/', '', $m[2]) . ' style="' . $look[$m[1]] . $align . '">';
        }, $html);
    }

    public static function text(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /** Our own pictures used in this writing */
    public static function photos(string $html): array
    {
        preg_match_all('#src="(uploads/[^"]+)"#', $html, $m);

        return array_values(array_unique($m[1]));
    }

    private static function read(string $html): DOMDocument
    {
        $d = new DOMDocument;
        $was = libxml_use_internal_errors(true);
        $d->loadHTML('<?xml encoding="UTF-8"><html><body><div id="amka-root">' . $html . '</div></body></html>', LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($was);

        return $d;
    }

    private static function copy(DOMNode $from, DOMNode $to, DOMDocument $out): void
    {
        foreach ($from->childNodes as $n) {
            if ($n instanceof DOMText) {
                $to->appendChild($out->createTextNode($n->data));
                continue;
            }
            if (! $n instanceof DOMElement) {
                continue;       // comments and the like
            }
            $tag = strtolower($n->tagName);
            if (in_array($tag, self::DROP, true)) {
                continue;
            }
            $tag = self::SAME[$tag] ?? $tag;
            if (! isset(self::TAGS[$tag]) || ($tag === 'p' && $n->getElementsByTagName('*')->length && self::holdsBlocks($n))) {
                self::copy($n, $to, $out);
                continue;
            }
            $new = $out->createElement($tag);
            $ok = true;
            foreach (self::TAGS[$tag] as $a) {
                $v = self::value($tag, $a, trim($n->getAttribute($a)));
                if ($v !== null) {
                    $new->setAttribute($a, $v);
                } elseif (in_array($a, ['src', 'href'], true)) {
                    $ok = false;
                }
            }
            if (! $ok) {
                self::copy($n, $to, $out);      // a bad link keeps its words; a bad picture or video is gone
                continue;
            }
            // Only the two safe looks Summernote offers: where a paragraph sits, and how wide a picture is
            $style = $n->getAttribute('style');
            if (in_array($tag, ['p', 'h2', 'h3', 'h4'], true) && preg_match('/text-align:\s*(center|right)\b/i', $style, $m)) {
                $new->setAttribute('class', strtolower($m[1]));
            }
            if ($tag === 'img' && preg_match('/(?:^|;)\s*width:\s*(25|50)%/', $style, $m)) {
                $new->setAttribute('class', $m[1] === '25' ? 'quarter' : 'half');
            }
            $to->appendChild($new);
            if (! in_array($tag, ['img', 'br', 'hr', 'iframe'], true)) {
                self::copy($n, $new, $out);
            }
        }
    }

    private static function holdsBlocks(DOMElement $n): bool
    {
        foreach ($n->childNodes as $c) {
            if ($c instanceof DOMElement && in_array(strtolower($c->tagName), ['p', 'div', 'ul', 'ol', 'table', 'blockquote', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'iframe'], true)) {
                return true;
            }
        }

        return false;
    }

    private static function value(string $tag, string $attr, string $v): ?string
    {
        if ($attr === 'alt') {
            return mb_substr($v, 0, 200);
        }
        if (in_array($attr, ['colspan', 'rowspan'], true)) {
            return ctype_digit($v) && $v > 1 && $v < 21 ? $v : null;
        }
        $v = preg_replace('/[\x00-\x20]+/', '', $v);
        if ($tag === 'iframe') {
            $v = preg_replace('#^//#', 'https://', $v);

            return preg_match('#^https://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([\w-]{6,20})#', $v, $m) ? 'https://www.youtube-nocookie.com/embed/' . $m[1]
                : (preg_match('#^https://player\.vimeo\.com/video/(\d+)#', $v, $m) ? 'https://player.vimeo.com/video/' . $m[1] : null);
        }
        if ($tag === 'img') {
            if (preg_match('#(?:^|/)(uploads/blog/[\w.-]+)$#', $v, $m)) {
                return $m[1];
            }

            return preg_match('#^https://[^"<>]+$#i', $v) ? $v : null;
        }

        return preg_match('#^(https?://|mailto:|tel:|/(?!/)|\#)[^"<>]*$#i', $v) ? $v : null;
    }
}
