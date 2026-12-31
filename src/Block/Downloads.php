<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsStorageDownload\Block;

use FeWeDev\Base\Variables;
use Infrangible\CmsStorageDownload\Model\File;
use Infrangible\CmsStorageDownload\Model\Folders;
use Infrangible\CmsStorageDownload\Model\SizeFormatter;
use IntlDateFormatter;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Block\BlockInterface;

/**
 * The widget with the files of a folder.
 */
class Downloads extends Template implements BlockInterface
{
    /** @var string */
    protected $_template = 'Infrangible_CmsStorageDownload::downloads.phtml';

    /** @var File[]|null */
    private ?array $files = null;

    /**
     * @param Context $context
     * @param Folders $folders
     * @param SizeFormatter $sizeFormatter
     * @param Variables $variables
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected Folders $folders,
        protected SizeFormatter $sizeFormatter,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Shows nothing if the folder has no files.
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        return $this->getFiles() === [] ? '' : parent::_toHtml();
    }

    /**
     * Returns the files.
     *
     * @return File[]
     */
    public function getFiles(): array
    {
        if ($this->files === null) {
            try {
                $this->files = $this->folders->getFiles($this->getFolder(), $this->getText('sorting'));
            } catch (LocalizedException $exception) {
                $this->_logger->error($exception);

                $this->files = [];
            }
        }

        return $this->files;
    }

    /**
     * Returns the title.
     *
     * @return string
     */
    public function getTitle(): string
    {
        return $this->getText('title');
    }

    /**
     * Returns the folder.
     *
     * @return string
     */
    public function getFolder(): string
    {
        return $this->getText('folder');
    }

    /**
     * Tells whether an option of the widget is enabled.
     *
     * @param string $name
     *
     * @return bool
     */
    public function isEnabled(string $name): bool
    {
        return $this->getText($name) === '1';
    }

    /**
     * Returns the address of a file in the media directory.
     *
     * @param File $file
     *
     * @return string
     */
    public function getFileUrl(File $file): string
    {
        return $this->_urlBuilder->getBaseUrl(['_type' => UrlInterface::URL_TYPE_MEDIA]) .
            implode('/', array_map(rawurlencode(...), explode('/', $file->path)));
    }

    /**
     * Returns the size of a file.
     *
     * @param File $file
     *
     * @return string
     */
    public function getFileSize(File $file): string
    {
        return $this->sizeFormatter->format($file->size);
    }

    /**
     * Returns the size of all files.
     *
     * @return string
     */
    public function getTotalSize(): string
    {
        return $this->sizeFormatter->format(
            array_sum(array_map(static fn (File $file): int => $file->size, $this->getFiles()))
        );
    }

    /**
     * Returns the date of a file.
     *
     * @param File $file
     *
     * @return string
     */
    public function getFileDate(File $file): string
    {
        return $this->variables->stringValueOrDefault(
            $this->_localeDate->formatDateTime(
                $this->_localeDate->date($file->changedAt),
                IntlDateFormatter::MEDIUM,
                IntlDateFormatter::NONE
            )
        );
    }

    /**
     * Returns the address that packs the files.
     *
     * @return string
     */
    public function getArchiveUrl(): string
    {
        return $this->getUrl('infrangible_cmsstoragedownload/download/archive');
    }

    /**
     * Returns the signature of the folder.
     *
     * @return string
     */
    public function getSignature(): string
    {
        return $this->folders->getSignature($this->getFolder());
    }

    /**
     * Returns an option of the widget.
     *
     * @param string $name
     *
     * @return string
     */
    private function getText(string $name): string
    {
        return trim($this->variables->stringValueOrDefault($this->getData($name)));
    }
}
