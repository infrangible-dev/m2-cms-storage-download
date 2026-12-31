<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsStorageDownload\Test\Unit\Model;

use Infrangible\CmsStorageDownload\Model\SizeFormatter;
use Magento\Framework\Locale\ResolverInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests formatting the size of files.
 */
class SizeFormatterTest extends TestCase
{
    /**
     * The unit fits to the size, and the number to the language.
     *
     * @return void
     */
    public function testFormat(): void
    {
        $localeResolver = $this->createStub(ResolverInterface::class);
        $localeResolver->method('getLocale')->willReturn('de_DE');

        $sizeFormatter = new SizeFormatter($localeResolver);

        $this->assertSame('0 B', $sizeFormatter->format(0));
        $this->assertSame('999 B', $sizeFormatter->format(999));
        $this->assertSame('2 KB', $sizeFormatter->format(2048));
        $this->assertSame('1,5 MB', $sizeFormatter->format(1572864));
    }
}
