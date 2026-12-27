<?php

namespace PhpOffice\PhpSpreadsheet\Shared;

use GdImage;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\WMF\Reader\Detector;
use PhpOffice\WMF\Reader\EMF\GD as EmfReader;
use PhpOffice\WMF\Reader\WMF\GD as WmfReader;
use Throwable;

/**
 * Helper for Windows Metafiles (WMF, EMF and EMF+), based on phpoffice/wmf.
 */
class Metafile
{
    const TYPE_WMF = Detector::TYPE_WMF;
    const TYPE_EMF = Detector::TYPE_EMF;
    const TYPE_EMFPLUS = Detector::TYPE_EMFPLUS;

    const MIMETYPE_WMF = 'image/x-wmf';
    const MIMETYPE_EMF = 'image/x-emf';

    /**
     * Number of bytes needed to recognize a WMF or EMF header.
     */
    private const HEADER_LENGTH = 88;

    /**
     * Resolutions which phpoffice/wmf uses for WMF and EMF images.
     */
    private const WMF_DPI = WmfReader::DPI;
    private const EMF_DPI = EmfReader::DPI;

    /**
     * phpoffice/wmf scales down images which have more pixels than this.
     */
    private const MAX_IMAGE_PIXELS = 16000000;

    /** Logical units per inch of the WMF map modes: MM_TEXT, MM_LOMETRIC, MM_HIMETRIC, MM_LOENGLISH, MM_HIENGLISH, MM_TWIPS. */
    private const WMF_UNITS_PER_INCH = [1 => 96, 2 => 254, 3 => 2540, 4 => 100, 5 => 1000, 6 => 1440];

    /**
     * Get the metafile type (TYPE_WMF, TYPE_EMF or TYPE_EMFPLUS) of some content, or null if it is not a metafile.
     */
    public static function detect(string $content): ?string
    {
        $type = Detector::detect($content);

        return $type === Detector::TYPE_UNKNOWN ? null : $type;
    }

    /**
     * Get the metafile type (TYPE_WMF, TYPE_EMF or TYPE_EMFPLUS) of a file, or null if it is not a metafile.
     *
     * Works with any path readable by file_get_contents, including zip:// paths.
     */
    public static function detectFile(string $path): ?string
    {
        $ctx = File::getContext($path);
        $header = @file_get_contents($path, false, $ctx, 0, self::HEADER_LENGTH);
        if ($header === false || (!Detector::isWMF($header) && !Detector::isEMF($header))) {
            return null;
        }
        $content = @file_get_contents($path, false, $ctx);

        return ($content === false) ? null : self::detect($content);
    }

    /**
     * Get the file extension for a metafile type ("wmf" or "emf").
     */
    public static function getExtension(string $type): string
    {
        return $type === self::TYPE_WMF ? 'wmf' : 'emf';
    }

    /**
     * Get the mime type for a metafile type.
     */
    public static function getMimeType(string $type): string
    {
        return $type === self::TYPE_WMF ? self::MIMETYPE_WMF : self::MIMETYPE_EMF;
    }

    /**
     * Get the size in pixels of the image which toGdImage() makes, from the header of the metafile.
     *
     * The records are not drawn, so this is fast and needs little memory, also for a hostile file.
     *
     * @return null|array{int, int} width and height, or null if the header does not give them
     */
    public static function getSize(string $content): ?array
    {
        if (Detector::isWMF($content)) {
            $size = self::getWmfSize($content);
        } elseif (Detector::isEMF($content)) {
            $size = self::getEmfSize($content);
        } else {
            return null;
        }
        if ($size === null) {
            return null;
        }
        [$width, $height] = $size;
        if ($width * $height > self::MAX_IMAGE_PIXELS) {
            $ratio = sqrt(self::MAX_IMAGE_PIXELS / ($width * $height));
            $width = (int) max(1, floor($width * $ratio));
            $height = (int) max(1, floor($height * $ratio));
        }

        return [$width, $height];
    }

    /**
     * The bounding box of a placeable WMF, or the first window of a standard WMF.
     *
     * @return null|array{int, int}
     */
    private static function getWmfSize(string $content): ?array
    {
        if (Detector::isPlaceableWMF($content)) {
            /** @var array{left: int, top: int, right: int, bottom: int, inch: int} $bounds */
            $bounds = unpack('Vkey/vhandle/sleft/stop/sright/sbottom/vinch', $content);
        } else {
            $bounds = self::getWmfWindow($content);
            if ($bounds === null) {
                return null;
            }
        }
        $unitsPerInch = $bounds['inch'] ?: 1440;

        return [
            (int) max(1, ceil(abs($bounds['right'] - $bounds['left']) / $unitsPerInch * self::WMF_DPI)),
            (int) max(1, ceil(abs($bounds['bottom'] - $bounds['top']) / $unitsPerInch * self::WMF_DPI)),
        ];
    }

    /**
     * The first window which the records of a standard WMF define.
     *
     * @return null|array{left: int, top: int, right: int, bottom: int, inch: int}
     */
    private static function getWmfWindow(string $content): ?array
    {
        $mapMode = null;
        $origin = [0, 0];
        $extent = null;
        $contentLength = strlen($content);
        /** @var array{1: int} $headerSize */
        $headerSize = unpack('v', $content, 2);
        $position = 2 * $headerSize[1];
        while ($position + 6 <= $contentLength && $extent === null) {
            /** @var array{size: int, function: int} $record */
            $record = unpack('Vsize/vfunction', $content, $position);
            if ($record['size'] < 3 || $record['function'] === WmfReader::META_EOF) {
                break;
            }
            $parameters = substr($content, $position + 6, 4);
            if (strlen($parameters) === 4) {
                if ($record['function'] === WmfReader::META_SETMAPMODE && $mapMode === null) {
                    /** @var array{1: int} $value */
                    $value = unpack('v', $parameters);
                    $mapMode = $value[1];
                } elseif ($record['function'] === WmfReader::META_SETWINDOWORG) {
                    /** @var array{1: int, 2: int} $value */
                    $value = unpack('s2', $parameters);
                    $origin = [$value[2], $value[1]];
                } elseif ($record['function'] === WmfReader::META_SETWINDOWEXT) {
                    /** @var array{1: int, 2: int} $value */
                    $value = unpack('s2', $parameters);
                    $extent = [$value[2], $value[1]];
                }
            }
            $position += 2 * $record['size'];
        }
        if ($extent === null || $extent[0] === 0 || $extent[1] === 0) {
            return null;
        }

        return [
            'left' => $origin[0],
            'top' => $origin[1],
            'right' => $origin[0] + $extent[0],
            'bottom' => $origin[1] + $extent[1],
            'inch' => self::WMF_UNITS_PER_INCH[$mapMode ?? 0] ?? 1440,
        ];
    }

    /**
     * The frame of an EMF (in 0.01 mm), or its bounds (in device units) if the frame is empty.
     *
     * @return null|array{int, int}
     */
    private static function getEmfSize(string $content): ?array
    {
        if (strlen($content) < 40) {
            return null;
        }
        /** @var array{boundsLeft: int, boundsTop: int, boundsRight: int, boundsBottom: int, frameLeft: int, frameTop: int, frameRight: int, frameBottom: int} $header */
        $header = unpack('Vtype/Vsize/lboundsLeft/lboundsTop/lboundsRight/lboundsBottom/lframeLeft/lframeTop/lframeRight/lframeBottom', $content);
        $frameWidth = $header['frameRight'] - $header['frameLeft'];
        $frameHeight = $header['frameBottom'] - $header['frameTop'];
        if ($frameWidth > 0 && $frameHeight > 0) {
            return [
                (int) max(1, round($frameWidth / 2540 * self::EMF_DPI)),
                (int) max(1, round($frameHeight / 2540 * self::EMF_DPI)),
            ];
        }

        return [
            (int) max(1, $header['boundsRight'] - $header['boundsLeft'] + 1),
            (int) max(1, $header['boundsBottom'] - $header['boundsTop'] + 1),
        ];
    }

    /**
     * Render a metafile as a GD image.
     *
     * @throws Exception
     */
    public static function toGdImage(string $content): GdImage
    {
        $reader = Detector::isWMF($content) ? new WmfReader() : new EmfReader();

        try {
            if ($reader->loadFromString($content)) {
                $image = $reader->getResource();
                if ($image instanceof GdImage) {
                    return $image;
                }
            }
        } catch (Throwable $e) {
            throw new Exception('Unable to render metafile: ' . $e->getMessage(), 0, $e);
        }

        throw new Exception('Unable to render metafile');
    }

    /**
     * Render a metafile as PNG data.
     *
     * @throws Exception
     */
    public static function toPng(string $content): string
    {
        return self::encodePng(self::toGdImage($content));
    }

    /**
     * Render a metafile as a GD image, or null if it can not be rendered.
     */
    public static function tryToGdImage(?string $content): ?GdImage
    {
        if ($content === null) {
            return null;
        }

        try {
            return self::toGdImage($content);
        } catch (Exception) {
            return null;
        }
    }

    /**
     * Render a metafile as PNG data, or null if it can not be rendered.
     */
    public static function tryToPng(?string $content): ?string
    {
        $image = self::tryToGdImage($content);

        return ($image === null) ? null : self::encodePng($image);
    }

    private static function encodePng(GdImage $image): string
    {
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
