<?php

namespace PhpOffice\PhpSpreadsheet\Worksheet;

use Composer\Pcre\Preg;
use finfo;
use PhpOffice\PhpSpreadsheet\Exception as PhpSpreadsheetException;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Shared\Metafile;
use ZipArchive;

class Drawing extends BaseDrawing
{
    const IMAGE_TYPES_CONVERTION_MAP = [
        IMAGETYPE_GIF => IMAGETYPE_PNG,
        IMAGETYPE_JPEG => IMAGETYPE_JPEG,
        IMAGETYPE_PNG => IMAGETYPE_PNG,
        IMAGETYPE_BMP => IMAGETYPE_PNG,
    ];

    const UNSUPPORTED_IMAGE_TYPE_MESSAGE = 'Unsupported image type in comment background. Supported types: PNG, JPEG, BMP, GIF, WMF, EMF.';

    /**
     * Path.
     */
    private string $path;

    /**
     * Whether or not we are dealing with a URL.
     */
    private bool $isUrl;

    /**
     * Metafile type (Metafile::TYPE_WMF, Metafile::TYPE_EMF or Metafile::TYPE_EMFPLUS), null if not a metafile.
     */
    private ?string $metafileType = null;

    private bool $throwWhenTesting = false;

    /**
     * Create a new Drawing.
     */
    public function __construct()
    {
        // Initialise values
        $this->path = '';
        $this->isUrl = false;

        // Initialize parent
        parent::__construct();
    }

    /**
     * Get Filename.
     */
    public function getFilename(): string
    {
        return basename($this->path);
    }

    /**
     * Get indexed filename (using image index).
     */
    public function getIndexedFilename(): string
    {
        return md5($this->path) . '.' . $this->getExtension();
    }

    /**
     * Get Extension.
     */
    public function getExtension(): string
    {
        if (Preg::isMatch('~^data:image/([^;]+);base64,~', $this->path, $matches)) {
            return $matches[1];
        }
        if ($this->metafileType !== null) {
            return Metafile::getExtension($this->metafileType);
        }
        $exploded = explode('.', basename($this->path));

        return $exploded[count($exploded) - 1];
    }

    /**
     * Get full filepath to store drawing in zip archive.
     */
    public function getMediaFilename(): string
    {
        return sprintf('image%d%s', $this->getImageIndex(), $this->getImageFileExtensionForSave());
    }

    /**
     * Get Path.
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * Set Path.
     *
     * @param string $path File path
     * @param bool $verifyFile Verify file
     * @param ?ZipArchive $zip Zip archive instance
     * @param null|callable(string):bool $isWhitelisted
     *
     * @return $this
     */
    public function setPath(string $path, bool $verifyFile = true, ?ZipArchive $zip = null, bool $allowExternal = true, ?callable $isWhitelisted = null): static
    {
        $this->isUrl = false;
        $this->metafileType = null;
        if (Preg::isMatch('~^data:image/[a-z]+;base64,~', $path)) {
            $this->path = $path;

            return $this;
        }

        $this->path = '';
        if ($zip instanceof ZipArchive) {
            $zipPath = explode('#', $path)[1];
            $locate = @$zip->locateName($zipPath);
            if ($locate !== false) {
                $contents = $this->getContents($path);
                if ($contents !== null && $this->isImage($contents, $path)) {
                    $this->path = $path;
                    $this->tryMeta($contents);
                    $this->setSizesAndTypeFromString($contents);
                }
            }
        // Check if a URL has been passed.
        } elseif (
            Preg::isMatch('/^([\w.\s\x00-\x1f]+):/', $path)
            && !Preg::isMatch('~^[a-zA-Z]:~', $path)
        ) {
            if (!Preg::isMatch('/^(http|https|file|ftp|s3):/', $path)) {
                throw new PhpSpreadsheetException('Invalid protocol for linked drawing');
            }
            if ($this->throwWhenTesting) {
                throw new PhpSpreadsheetException('Deliberate exception on url path');
            }
            if (!$allowExternal) {
                return $this;
            }
            if ($isWhitelisted !== null && !$isWhitelisted($path)) {
                return $this;
            }
            // Implicit that it is a URL, rather store info than running check above on value in other places.
            $this->isUrl = true;
            $contents = $this->getContents($path);
            if ($contents !== null && $this->isImage($contents, $path)) {
                $this->path = $path;
                $this->tryMeta($contents);
                $this->setSizesAndTypeFromString($contents);
            }
        } else {
            if ($this->throwWhenTesting) {
                throw new PhpSpreadsheetException('Deliberate exception on local file path');
            }
            $exists = @file_exists($path);
            if ($exists !== false) {
                $contents = $this->getContents($path);
                if ($contents !== null && $this->isImage($contents, $path)) {
                    $this->path = $path;
                    $this->tryMeta($contents);
                    $this->setSizesAndTypeFromString($contents);
                }
            }
        }
        if ($this->path === '' && $verifyFile) {
            throw new PhpSpreadsheetException("File $path not found!");
        }

        if ($this->worksheet !== null) {
            if ($this->path !== '') {
                $this->worksheet->getCell($this->coordinates);
            }
        }

        return $this;
    }

    private function isImage(string $contents, string $path): bool
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($contents) ?: 'application/octet-stream';
        $retVal = false;
        if (str_starts_with($mime, 'image/')) {
            $retVal = true;
        } elseif ($mime === 'application/octet-stream') {
            $extension = pathinfo($path, PATHINFO_EXTENSION);
            $retVal = in_array($extension, ['bin', 'emf'], true);
        }
        if (!$retVal) {
            $retVal = Metafile::detect($contents) !== null;
        }

        return $retVal;
    }

    /**
     * Set Fact Sizes and Type of Image. The sizes of a Windows Metafile (WMF, EMF, EMF+) come from its header.
     */
    protected function tryMeta(string $contents): void
    {
        $this->metafileType = Metafile::detect($contents);
        if ($this->metafileType !== null && $this->imageWidth === 0 && $this->imageHeight === 0) {
            // The metafile is not rendered here: a reader calls this for each picture of the file which it reads.
            // If the header does not give the sizes, they stay unknown
            $size = Metafile::getSize($contents);
            if ($size !== null) {
                [$this->imageWidth, $this->imageHeight] = $size;
            }
        }
    }

    /**
     * Whether the image is a Windows Metafile (WMF, EMF or EMF+).
     */
    public function isMetafile(): bool
    {
        return $this->metafileType !== null;
    }

    /**
     * Get the Windows Metafile type (Metafile::TYPE_WMF, Metafile::TYPE_EMF or Metafile::TYPE_EMFPLUS), null if not a metafile.
     */
    public function getMetafileType(): ?string
    {
        return $this->metafileType;
    }

    /**
     * Get the contents of the image file.
     */
    public function getContents(?string $path = null): ?string
    {
        $path ??= $this->path;
        if ($path === '') {
            return null;
        }
        if (str_starts_with($path, 'zip://')) {
            return self::getZipMemberContents($path);
        }
        $contents = @file_get_contents($path, context: File::getContext($path));

        return ($contents === false) ? null : $contents;
    }

    /**
     * Read not more than the size which the zip directory gives for the member.
     * A zip:// stream does not stop there if a hostile file gives a size which is too small.
     */
    private static function getZipMemberContents(string $path): ?string
    {
        $stream = @fopen($path, 'rb');
        if ($stream === false) {
            return null;
        }
        $size = fstat($stream)['size'] ?? 0;
        $contents = ($size > 0) ? @stream_get_contents($stream, $size) : '';
        fclose($stream);

        return ($contents === false) ? null : $contents;
    }

    /**
     * Whether the image can be saved as PNG, JPEG (comment background, ...).
     */
    public function isSupportedForSave(): bool
    {
        return $this->metafileType !== null || array_key_exists($this->type, self::IMAGE_TYPES_CONVERTION_MAP);
    }

    /**
     * Get isURL.
     */
    public function getIsURL(): bool
    {
        return $this->isUrl;
    }

    /**
     * Get hash code.
     *
     * @return string Hash code
     */
    public function getHashCode(): string
    {
        return md5(
            $this->path
            . parent::getHashCode()
            . self::class
        );
    }

    /**
     * Get Image Type for Save.
     */
    public function getImageTypeForSave(): int
    {
        // Windows Metafiles are converted to PNG
        if ($this->metafileType !== null) {
            return IMAGETYPE_PNG;
        }
        if (!array_key_exists($this->type, self::IMAGE_TYPES_CONVERTION_MAP)) {
            throw new PhpSpreadsheetException(self::UNSUPPORTED_IMAGE_TYPE_MESSAGE);
        }

        return self::IMAGE_TYPES_CONVERTION_MAP[$this->type];
    }

    /**
     * Get Image file extension for Save.
     */
    public function getImageFileExtensionForSave(bool $includeDot = true): string
    {
        $result = image_type_to_extension($this->getImageTypeForSave(), $includeDot);

        return "$result";
    }

    /**
     * Get Image mime type.
     */
    public function getImageMimeType(): string
    {
        return image_type_to_mime_type($this->getImageTypeForSave());
    }

    /** @internal */
    public function setThrowWhenTesting(bool $throwWhenTesting): void
    {
        $this->throwWhenTesting = $throwWhenTesting;
    }
}
