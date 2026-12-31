<?php

namespace Tests\Unit;

use App\Support\RichText;
use PHPUnit\Framework\TestCase;

class RichTextTest extends TestCase
{
    public function test_formatting_is_kept_and_unsafe_parts_are_dropped(): void
    {
        $this->assertSame(
            '<h3>Healing</h3> <p><strong>Peace &amp; calm</strong> &ndash; ok</p>',
            (string) RichText::html('<h3 style="x">Healing</h3> <p onclick="a()"><strong>Peace &amp; calm</strong> &ndash; ok</p><script>alert(1)</script>')
        );
        foreach (['<img src=x onerror=alert(1)><p>a</p>', '<<p>script>alert(1)</script>', '<p title=">" onmouseover="x()">a</p>', '<scr<script></script>ipt>x</script><p>a</p>'] as $bad) {
            $this->assertDoesNotMatchRegularExpression('/<(?!\/?p>)/', (string) RichText::html($bad));
        }
        $this->assertSame("one<br />\ntwo", (string) RichText::html("one\ntwo"));
    }

    public function test_summary_is_short_plain_text_without_the_heading(): void
    {
        $this->assertSame('Peace & calm A service…', RichText::summary('<h3>Healing</h3><p>Peace &amp; calm</p><p>A service for you</p>', 5));
        $this->assertSame('', RichText::summary(null));
    }
}
