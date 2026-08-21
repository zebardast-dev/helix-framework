<?php

namespace Helix\Tests\Media;

use Helix\Media\Handlers\SvgHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SvgHandlerTest extends TestCase
{
    private const NS = 'http://www.w3.org/2000/svg';

    /**
     * Payloads that must never survive an upload, paired with the fragment
     * that proves they did. Every one of these reached disk before the
     * sanitizer was rewritten.
     */
    public static function dangerousPayloads(): array
    {
        $ns = self::NS;

        return [
            'event handler on the root element' => [
                '<svg xmlns="' . $ns . '" onload="alert(1)"><rect/></svg>',
                'onload',
            ],
            'event handler on a child element' => [
                '<svg xmlns="' . $ns . '"><rect onclick="alert(1)"/></svg>',
                'onclick',
            ],
            'event handler on a nested element' => [
                '<svg xmlns="' . $ns . '"><g><g><rect onmouseover="alert(1)"/></g></g></svg>',
                'onmouseover',
            ],
            'script element' => [
                '<svg xmlns="' . $ns . '"><script>alert(1)</script></svg>',
                'alert',
            ],
            'foreignObject element' => [
                '<svg xmlns="' . $ns . '"><foreignObject><b>x</b></foreignObject></svg>',
                'foreignObject',
            ],
            'nested foreignObject' => [
                '<svg xmlns="' . $ns . '"><g><foreignObject><b>x</b></foreignObject></g></svg>',
                'foreignObject',
            ],
            'javascript: href' => [
                '<svg xmlns="' . $ns . '"><a href="javascript:alert(1)">x</a></svg>',
                'javascript',
            ],
            'javascript: href split by a tab entity' => [
                '<svg xmlns="' . $ns . '"><a href="java&#9;script:alert(1)">x</a></svg>',
                'script:',
            ],
            'data:text/html href' => [
                '<svg xmlns="' . $ns . '"><a href="data:text/html;base64,PHNjcmlwdD4=">x</a></svg>',
                'text/html',
            ],
            'data:image/svg+xml href' => [
                '<svg xmlns="' . $ns . '"><a href="data:image/svg+xml;base64,PHN2Zz4=">x</a></svg>',
                'svg+xml;base64',
            ],
            'SMIL animation rewriting href' => [
                '<svg xmlns="' . $ns . '"><a><animate attributeName="href" values="javascript:alert(1)"/></a></svg>',
                'animate',
            ],
            'SMIL set rewriting an event handler' => [
                '<svg xmlns="' . $ns . '"><set attributeName="onload" to="alert(1)"/></svg>',
                '<set',
            ],
            'style attribute with expression()' => [
                '<svg xmlns="' . $ns . '"><rect style="width:expression(alert(1))"/></svg>',
                'expression',
            ],
            'style element with @import' => [
                '<svg xmlns="' . $ns . '"><style>@import url(//evil.test/x.css);</style></svg>',
                '@import',
            ],
            'iframe element' => [
                '<svg xmlns="' . $ns . '"><iframe src="//evil.test"></iframe></svg>',
                'iframe',
            ],
        ];
    }

    #[DataProvider('dangerousPayloads')]
    public function test_it_strips_dangerous_markup(string $svg, string $fragment): void
    {
        $result = $this->upload($svg);

        if (!empty($result['error'])) {
            $this->addToAssertionCount(1);
            return;
        }

        $this->assertStringNotContainsStringIgnoringCase(
            $fragment,
            $result['contents'],
            'Payload survived sanitising: ' . $result['contents']
        );
    }

    public function test_it_rejects_a_document_with_a_doctype(): void
    {
        $bomb = '<!DOCTYPE svg [<!ENTITY a "AAAA"><!ENTITY b "&a;&a;&a;&a;">]>'
            . '<svg xmlns="' . self::NS . '"><text>&b;</text></svg>';

        $this->assertNotEmpty($this->upload($bomb)['error']);
    }

    public function test_it_rejects_a_non_svg_root_element(): void
    {
        $this->assertNotEmpty($this->upload('<html><body>x</body></html>')['error']);
    }

    public function test_it_rejects_malformed_xml(): void
    {
        $this->assertNotEmpty($this->upload('<svg><unclosed></svg>')['error']);
    }

    public function test_it_leaves_a_legitimate_icon_untouched(): void
    {
        $svg = '<svg xmlns="' . self::NS . '" viewBox="0 0 24 24" fill="none">'
            . '<path d="M4 4h16v16H4z" stroke="#333" stroke-width="2"/>'
            . '<use href="#glyph"/>'
            . '<a href="https://example.test/docs">link</a>'
            . '<rect style="fill:#f00;stroke-width:1"/>'
            . '</svg>';

        $result = $this->upload($svg);

        $this->assertArrayNotHasKey('error', $result);
        $this->assertSame($svg, $result['contents']);
    }

    public function test_it_keeps_animations_that_do_not_target_sensitive_attributes(): void
    {
        $svg = '<svg xmlns="' . self::NS . '"><rect>'
            . '<animate attributeName="width" values="1;2;3" dur="1s"/>'
            . '</rect></svg>';

        $this->assertStringContainsString('<animate', $this->upload($svg)['contents']);
    }

    public function test_it_ignores_files_that_are_not_svg(): void
    {
        $file = ['name' => 'photo.png', 'tmp_name' => '/nonexistent/photo.png'];

        $this->assertSame($file, (new SvgHandler())->sanitize($file));
    }

    /**
     * @return array{error?: string, contents: string}
     */
    private function upload(string $svg): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'hxsvg');
        file_put_contents($tmp, $svg);

        $result = (new SvgHandler())->sanitize(['name' => 'icon.svg', 'tmp_name' => $tmp]);

        $result['contents'] = is_readable($tmp) ? (string) file_get_contents($tmp) : '';

        @unlink($tmp);

        return $result;
    }
}
