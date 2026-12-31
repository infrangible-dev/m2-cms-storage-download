<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsStorageDownload\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The orders of the files.
 */
class Sorting implements OptionSourceInterface
{
    public const NAME = 'name';

    public const NEWEST = 'newest';

    /**
     * Returns the options.
     *
     * @return array
     * @phpstan-return array<int, array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::NAME, 'label' => __('Name')],
            ['value' => self::NEWEST, 'label' => __('Newest first')]
        ];
    }
}
