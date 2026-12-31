<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsStorageDownload\Model;

use Magento\Framework\Locale\ResolverInterface;
use NumberFormatter;

/**
 * Formats the size of files in the language of the store view.
 */
class SizeFormatter
{
    private const UNITS = ['B', 'KB', 'MB', 'GB', 'TB'];

    /**
     * @param ResolverInterface $localeResolver
     */
    public function __construct(protected ResolverInterface $localeResolver)
    {
    }

    /**
     * Returns the size with the fitting unit, for example "1.5 MB".
     *
     * @param int $bytes
     *
     * @return string
     */
    public function format(int $bytes): string
    {
        $size = (float)$bytes;
        $unit = 0;

        while ($size >= 1000 && $unit < count(self::UNITS) - 1) {
            $size /= 1024;
            $unit++;
        }

        $formatter = new NumberFormatter($this->localeResolver->getLocale(), NumberFormatter::DECIMAL);

        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $unit > 1 ? 1 : 0);

        return sprintf('%s %s', $formatter->format($size), self::UNITS[ $unit ]);
    }
}
