<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsStorageDownload\Model\Config\Source;

use Infrangible\CmsStorageDownload\Model\Folders;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * The folders of the media gallery.
 */
class Folder implements OptionSourceInterface
{
    /**
     * @param Folders $folders
     * @param LoggerInterface $logging
     */
    public function __construct(protected Folders $folders, protected LoggerInterface $logging)
    {
    }

    /**
     * Returns the options.
     *
     * @return array
     * @phpstan-return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        try {
            $paths = $this->folders->getPaths();
        } catch (LocalizedException $exception) {
            $this->logging->error($exception);

            $paths = [];
        }

        return array_map(static fn (string $path): array => ['value' => $path, 'label' => $path], array_values($paths));
    }
}
