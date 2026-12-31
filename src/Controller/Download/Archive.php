<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsStorageDownload\Controller\Download;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\CmsStorageDownload\Model\Archive as ArchiveModel;
use Infrangible\CmsStorageDownload\Model\File;
use Infrangible\CmsStorageDownload\Model\Folders;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\ResultInterface;
use Psr\Log\LoggerInterface;

/**
 * Downloads all or the selected files of a folder as ZIP file.
 */
class Archive implements HttpGetActionInterface
{
    /**
     * @param RequestInterface $request
     * @param Folders $folders
     * @param ArchiveModel $archive
     * @param FileFactory $fileFactory
     * @param ForwardFactory $forwardFactory
     * @param Variables $variables
     * @param LoggerInterface $logging
     */
    public function __construct(
        protected RequestInterface $request,
        protected Folders $folders,
        protected ArchiveModel $archive,
        protected FileFactory $fileFactory,
        protected ForwardFactory $forwardFactory,
        protected Variables $variables,
        protected LoggerInterface $logging
    ) {
    }

    /**
     * Returns the file, or the page for missing pages.
     *
     * @return ResponseInterface|ResultInterface
     */
    public function execute(): ResponseInterface|ResultInterface
    {
        $folder = $this->getText('folder');

        try {
            $files = $this->folders->isSigned($folder, $this->getText('signature')) ? $this->getFiles($folder) : [];

            if ($files !== []) {
                return $this->fileFactory->create(
                    $this->getFileName($folder),
                    ['type' => 'filename', 'value' => $this->archive->create($files), 'rm' => true],
                    DirectoryList::VAR_DIR,
                    'application/zip'
                );
            }
        } catch (Exception $exception) {
            $this->logging->error($exception);
        }

        return $this->forwardFactory->create()->forward('noroute');
    }

    /**
     * Returns the selected files, or all without selection. Names that are not in the folder are ignored.
     *
     * @param string $folder
     *
     * @return File[]
     * @throws Exception
     */
    private function getFiles(string $folder): array
    {
        $files = $this->folders->getFiles($folder);
        $names = $this->request->getParam('files');

        if (! is_array($names) || $names === []) {
            return $files;
        }

        return array_filter($files, static fn (File $file): bool => in_array($file->name, $names, true));
    }

    /**
     * Returns the name of the ZIP file: the one of the folder.
     *
     * @param string $folder
     *
     * @return string
     */
    private function getFileName(string $folder): string
    {
        $names = explode('/', $folder);

        return preg_replace('/[^A-Za-z0-9_-]+/', '_', end($names)) . '.zip';
    }

    /**
     * Returns a parameter of the request.
     *
     * @param string $name
     *
     * @return string
     */
    private function getText(string $name): string
    {
        return $this->variables->stringValueOrDefault($this->request->getParam($name));
    }
}
