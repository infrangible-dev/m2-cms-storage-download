<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsStorageDownload\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\CmsStorageDownload\Model\Config\Source\Sorting;
use Infrangible\CmsStorageDownload\Model\File;
use Infrangible\CmsStorageDownload\Model\FileFactory;
use Infrangible\CmsStorageDownload\Model\Folders;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests reading the folders of the media gallery.
 */
class FoldersTest extends TestCase
{
    /** Files and folders, with null for folders and the time of the change for files. */
    private const PATHS = [
        'customer'                    => null,
        'customer/id-card.pdf'        => 1,
        'wysiwyg'                     => null,
        'wysiwyg/.thumbs'             => null,
        'wysiwyg/manuals'             => null,
        'wysiwyg/manuals/.htaccess'   => 1,
        'wysiwyg/manuals/Part 10.pdf' => 30,
        'wysiwyg/manuals/part 2.pdf'  => 20,
        'wysiwyg/manuals/old'         => null
    ];

    /**
     * Hidden folders and the ones outside of the gallery are not offered.
     *
     * @return void
     * @throws FileSystemException
     * @throws ValidatorException
     */
    public function testPaths(): void
    {
        $this->assertSame(
            ['wysiwyg', 'wysiwyg/manuals', 'wysiwyg/manuals/old'],
            $this->createFolders()->getPaths()
        );
    }

    /**
     * The files are sorted, without folders and hidden files.
     *
     * @return void
     * @throws FileSystemException
     * @throws ValidatorException
     */
    public function testFiles(): void
    {
        $folders = $this->createFolders();

        $this->assertSame(['part 2.pdf', 'Part 10.pdf'], $this->getNames($folders->getFiles('wysiwyg/manuals')));
        $this->assertSame(
            ['Part 10.pdf', 'part 2.pdf'],
            $this->getNames($folders->getFiles('wysiwyg/manuals', Sorting::NEWEST))
        );
    }

    /**
     * Other folders have no files.
     *
     * @param string $path
     *
     * @dataProvider getForbiddenPaths
     * @return void
     * @throws FileSystemException
     * @throws ValidatorException
     */
    #[DataProvider('getForbiddenPaths')]
    public function testForbiddenPath(string $path): void
    {
        $this->assertSame([], $this->createFolders()->getFiles($path));
    }

    /**
     * Returns paths that must not be read.
     *
     * @return array<string, array{string}>
     */
    public static function getForbiddenPaths(): array
    {
        return [
            'empty'         => [''],
            'other folder'  => ['customer'],
            'parent folder' => ['wysiwyg/../customer'],
            'hidden folder' => ['wysiwyg/.thumbs'],
            'absolute path' => ['/wysiwyg/manuals']
        ];
    }

    /**
     * A signature only fits to its folder.
     *
     * @return void
     */
    public function testSignature(): void
    {
        $folders = $this->createFolders();

        $signature = $folders->getSignature('wysiwyg/manuals');

        $this->assertTrue($folders->isSigned('wysiwyg/manuals', $signature));
        $this->assertFalse($folders->isSigned('wysiwyg/manuals/old', $signature));
        $this->assertFalse($folders->isSigned('wysiwyg/manuals', ''));
    }

    /**
     * Returns the names of files.
     *
     * @param File[] $files
     *
     * @return string[]
     */
    private function getNames(array $files): array
    {
        return array_map(static fn (File $file): string => $file->name, $files);
    }

    /**
     * Creates the class with the paths of the test.
     *
     * @return Folders
     */
    private function createFolders(): Folders
    {
        $directory = $this->createStub(ReadInterface::class);
        $directory->method('isDirectory')->willReturnCallback(
            static fn (string $path): bool => array_key_exists($path, self::PATHS) && self::PATHS[ $path ] === null
        );
        $directory->method('isFile')->willReturnCallback(
            static fn (string $path): bool => isset(self::PATHS[ $path ])
        );
        $directory->method('read')->willReturnCallback(
            static fn (string $path): array => array_values(
                array_filter(
                    array_keys(self::PATHS),
                    static fn (string $childPath): bool => dirname($childPath) === $path
                )
            )
        );
        $directory->method('stat')->willReturnCallback(
            static fn (string $path): array => ['size' => 100, 'mtime' => self::PATHS[ $path ]]
        );

        $filesystem = $this->createStub(Filesystem::class);
        $filesystem->method('getDirectoryRead')->willReturn($directory);

        $fileFactory = $this->createStub(FileFactory::class);
        $fileFactory->method('create')->willReturnCallback(
            static fn (array $data): File => new File(
                $data[ 'path' ],
                $data[ 'name' ],
                $data[ 'size' ],
                $data[ 'changedAt' ]
            )
        );

        $encryptor = $this->createStub(EncryptorInterface::class);
        $encryptor->method('hash')->willReturnCallback(static fn (string $data): string => sha1($data));

        return new Folders($filesystem, $fileFactory, $encryptor, new Variables());
    }
}
