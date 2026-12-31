<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsStorageDownload\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem;
use Magento\Framework\Math\Random;
use ZipArchive;

/**
 * Creates ZIP files.
 */
class Archive
{
    private const DIRECTORY = 'infrangible_cms_storage_download';

    /**
     * @param Filesystem $filesystem
     * @param Random $random
     */
    public function __construct(protected Filesystem $filesystem, protected Random $random)
    {
    }

    /**
     * Creates a ZIP file. The files are not compressed: most of them already are, and it keeps the load low.
     *
     * @param File[] $files
     *
     * @return string path in the var directory
     * @throws LocalizedException if the file cannot be created
     */
    public function create(array $files): string
    {
        $mediaDirectory = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);
        $varDirectory = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);

        $varDirectory->create(self::DIRECTORY);

        $path = sprintf('%s/%s.zip', self::DIRECTORY, $this->random->getUniqueHash());

        $zipArchive = new ZipArchive();

        if ($zipArchive->open($varDirectory->getAbsolutePath($path), ZipArchive::CREATE) !== true) {
            throw new LocalizedException(__('The files could not be packed.'));
        }

        foreach ($files as $file) {
            $zipArchive->addFile($mediaDirectory->getAbsolutePath($file->path), $file->name);
            $zipArchive->setCompressionName($file->name, ZipArchive::CM_STORE);
        }

        if (! $zipArchive->close()) {
            throw new LocalizedException(__('The files could not be packed.'));
        }

        return $path;
    }
}
