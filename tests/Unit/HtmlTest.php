<?php

namespace BookManager\Tests\Unit;

use BookManager\Security\Html;
use PHPUnit\Framework\TestCase;

final class HtmlTest extends TestCase
{
    public function testEscapesHtmlSpecialCharactersForTextRendering(): void
    {
        self::assertTrue(class_exists(Html::class), 'Html must exist before escaping is tested.');

        self::assertSame(
            '&lt;script&gt;&quot;&#039;&amp;&lt;/script&gt;',
            Html::escape('<script>"\'&</script>')
        );
    }

    public function testEscapesNullAsAnEmptyString(): void
    {
        self::assertTrue(class_exists(Html::class), 'Html must exist before escaping is tested.');

        self::assertSame('', Html::escape(null));
    }
}
