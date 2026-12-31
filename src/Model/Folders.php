<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsStorageDownload\Model;

use FeWeDev\Base\Variables;
use Infrangible\CmsStorageDownload\Model\Config\Source\Sorting;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;

/**
 * Reads the folders of the media gallery. Other folders of the media directory, for example with uploads of customers,
 * are never read.
 */
class Folders
{
    private const ROOT = 'wysiwyg';

    /**
     * @param Filesystem $filesystem
     * @param FileFactory $fileFactory
     * @param EncryptorInterface $encryptor
     * @param Variables $variables
     */
    public function __construct(
        protected Filesystem $filesystem,
        protected FileFactory $fileFactory,
        protected EncryptorInterface $encryptor,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the paths of all folders.
     *
     * @return string[]
     * @throws FileSystemException
     * @throws ValidatorException
     */
    public function getPaths(): array
    {
        $mediaDirectory = $this->getMediaDirectory();

        $paths = [];
        $openPaths = $mediaDirectory->isDirectory(self::ROOT) ? [self::ROOT] : [];

        while ($openPaths !== []) {
            $path = array_shift($openPaths);
            $paths[] = $path;

            foreach ($mediaDirectory->read($path) as $childPath) {
                if (! $this->isHidden($childPath) && $mediaDirectory->isDirectory($childPath)) {
                    $openPaths[] = $childPath;
                }
            }
        }

        sort($paths, SORT_NATURAL | SORT_FLAG_CASE);

        return $paths;
    }

    /**
     * Returns the files of a folder, without the ones of its subfolders.
     *
     * @param string $path
     * @param string $sorting see Sorting
     *
     * @return File[] empty if the folder does not exist
     * @throws FileSystemException
     * @throws ValidatorException
     */
    public function getFiles(string $path, string $sorting = Sorting::NAME): array
    {
        $mediaDirectory = $this->getMediaDirectory();

        if (! $this->isAllowed($path) || ! $mediaDirectory->isDirectory($path)) {
            return [];
        }

        $files = [];

        foreach ($mediaDirectory->read($path) as $filePath) {
            if (! $this->isHidden($filePath) && $mediaDirectory->isFile($filePath)) {
                $values = $mediaDirectory->stat($filePath);

                $files[] = $this->fileFactory->create(
                    [
                        'path'      => $filePath,
                        'name'      => $this->getName($filePath),
                        'size'      => $this->variables->intValue($values[ 'size' ] ?? 0),
                        'changedAt' => $this->variables->intValue($values[ 'mtime' ] ?? 0)
                    ]
                );
            }
        }

        usort(
            $files,
            static fn (File $file, File $otherFile): int => $sorting === Sorting::NEWEST ?
                $otherFile->changedAt <=> $file->changedAt : strnatcasecmp($file->name, $otherFile->name)
        );

        return $files;
    }

    /**
     * Returns the signature of a folder. Only folders of widgets have one, so other folders cannot be downloaded.
     *
     * @param string $path
     *
     * @return string
     */
    public function getSignature(string $path): string
    {
        return $this->encryptor->hash('infrangible_cms_storage_download:' . $path);
    }

    /**
     * Checks the signature of a folder.
     *
     * @param string $path
     * @param string $signature
     *
     * @return bool
     */
    public function isSigned(string $path, string $signature): bool
    {
        return hash_equals($this->getSignature($path), $signature);
    }

    /**
     * Tells whether the folder belongs to the media gallery.
     *
     * @param string $path
     *
     * @return bool
     */
    private function isAllowed(string $path): bool
    {
        $names = explode('/', $path);

        return $names[ 0 ] === self::ROOT &&
            array_filter($names, static fn (string $name): bool => $name === '' || $name[ 0 ] === '.') === [];
    }

    /**
     * Tells whether a file or folder is hidden, for example the one with the previews.
     *
     * @param string $path
     *
     * @return bool
     */
    private function isHidden(string $path): bool
    {
        return str_starts_with($this->getName($path), '.');
    }

    /**
     * Returns the last part of a path.
     *
     * @param string $path
     *
     * @return string
     */
    private function getName(string $path): string
    {
        $position = strrpos($path, '/');

        return $position === false ? $path : substr($path, $position + 1);
    }

    /**
     * Returns the media directory.
     *
     * @return ReadInterface
     */
    private function getMediaDirectory(): ReadInterface
    {
        return $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);
    }
}
