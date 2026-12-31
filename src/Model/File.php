<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsStorageDownload\Model;

/**
 * A file of a folder.
 */
class File
{
    /**
     * @param string $path path in the media directory
     * @param string $name
     * @param int $size in bytes
     * @param int $changedAt timestamp
     */
    public function __construct(
        public readonly string $path,
        public readonly string $name,
        public readonly int $size,
        public readonly int $changedAt
    ) {
    }

    /**
     * Returns the type: the extension in lower case.
     *
     * @return string
     */
    public function getType(): string
    {
        $position = strrpos($this->name, '.');

        return $position === false ? '' : strtolower(substr($this->name, $position + 1));
    }
}
