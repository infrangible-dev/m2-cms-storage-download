# Infrangible CMS Storage Download

A widget that offers the files of a folder of the media gallery for download, for example manuals, data sheets, price
lists or press photos. New files in the folder appear on the page without changing its content.

## Usage

1. Upload the files to a folder of the media gallery. Magento only accepts images there; the module
   [CMS Storage](https://www.infrangible.dev/modules/cms-storage) adds PDF, ZIP and other files.
2. Add the widget **File Downloads** to a CMS page or block, or under Content > Widgets.

| Option                    | Description                                                                |
|---------------------------|----------------------------------------------------------------------------|
| Folder                    | A folder of the media gallery. Files in its subfolders are not shown.      |
| Title                     | Heading above the files                                                    |
| Show Files                | Lists the files. Without the list, only the ZIP file with all is offered.  |
| Sort By                   | Name or newest first                                                       |
| Show Date, Show Size      | Shows when the file was changed and how large it is                        |
| Select Files for Download | Adds check boxes; without a selection, the ZIP file contains all files     |
| Download All Files as ZIP | Shows a button for all files, if files cannot be selected                  |

A folder without files shows nothing. Pages in the full page cache show new files after the cache was refreshed.

## Security

- Single files are linked with their address in the media directory.
- ZIP files are only created for folders that a widget offers: their address is signed. Folders outside of the media
  gallery, for example with uploads of customers, can never be downloaded.
- The files are packed without compression, which keeps the load of the server low, and the ZIP file is deleted after
  the download.

The ZIP files need the media directory on the server; they do not work with remote storage such as AWS S3.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

The module works with Luma and with the Hyvä theme. Generate the styles of the Hyvä theme again after the installation
(`bin/magento hyva:config:generate`, then `npm run build` in the folder `web/tailwind` of the theme).

## Installation

```bash
composer require infrangible/m2-cms-storage-download
bin/magento module:enable Infrangible_CmsStorageDownload
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible CMS Storage Download is licensed under the MIT License - see the LICENSE file for details.
