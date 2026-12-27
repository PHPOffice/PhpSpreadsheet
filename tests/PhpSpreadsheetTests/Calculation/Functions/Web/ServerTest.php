<?php

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Web;

use Exception;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class ServerTest extends TestCase
{
    private static Process $httpServer;

    private const HOST = 'localhost';
    private const PORT = 8080;
    private const SERVER = self::HOST . ':' . self::PORT;
    private const DIRECT = 'http://' . self::SERVER . '/direct.php';
    private const REDIRECT = 'http://' . self::SERVER . '/redirect.php';
    private const OLDVALUE = 'LOCAL_REDIRECT_SECRET2';
    private const NEWVALUE = 'LOCAL_REDIRECT_SECRET3';
    private const IMAGE_DIRECT = __DIR__ . '/blue_square.png.xlsx';
    private const IMAGE_REDIRECT = __DIR__ . '/blue_square.php.xlsx';
    private const IMAGE_START = 'http://' . self::SERVER . '/blue_square';

    public static function setUpBeforeClass(): void
    {
        self::$httpServer = new Process([
            PHP_BINARY,
            '-S',
            self::SERVER,
            '-t',
            __DIR__,
        ]);
        self::$httpServer->start();
        $deadline = microtime(true) + 5.0; // wait up to 5 seconds
        while (microtime(true) < $deadline) {
            $fp = @fsockopen(self::HOST, self::PORT, $errno, $errstr, 0.1);
            if ($fp !== false) {
                fclose($fp);

                return;
            }
            usleep(50_000); // 50ms
        }
    }

    public static function tearDownAfterClass(): void
    {
        self::$httpServer->stop();
    }

    public function xtestServer(): void
    {
        try {
            self::assertSame(self::NEWVALUE, file_get_contents(self::DIRECT));
            self::assertSame(self::NEWVALUE, file_get_contents(self::REDIRECT));
        } catch (Exception $e) {
            $message = $e->getMessage();
            if (str_contains($message, 'refused')) {
                self::markTestSkipped('Unable to use web server');
            }

            throw $e;
        }
    }

    public function xtestReadFile(): void
    {
        $reader = new XlsxReader();
        $spreadsheet = $reader->load(__DIR__ . '/redirect.xlsx');
        $spreadsheet->setDomainWhiteList(['localhost']);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame(self::OLDVALUE, $sheet->getCell('A1')->getOldCalculatedValue());
        self::assertSame(self::OLDVALUE, $sheet->getCell('A2')->getOldCalculatedValue());
        self::assertSame(self::NEWVALUE, $sheet->getCell('A1')->getCalculatedValue(), 'no redirect so recomputed');
        self::assertSame(self::OLDVALUE, $sheet->getCell('A2')->getCalculatedValue(), 'redirect so use old computed');
    }

    public function xtestNew(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->setDomainWhiteList(['localhost']);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('G1')->setValue(self::DIRECT);
        $sheet->getCell('A1')->setValue('=WEBSERVICE(G1)');
        self::assertSame(self::NEWVALUE, $sheet->getCell('A1')->getCalculatedValue(), 'no redirect so computed');
        $sheet->getCell('G2')->setValue(self::REDIRECT);
        $sheet->getCell('A2')->setValue('=WEBSERVICE(G2)');
        self::assertNull(
            $sheet->getCell('A2')->getCalculatedValue(),
            'redirect so not computed'
        );
    }

    private static function allowLocalhost(string $path): bool
    {
        return str_starts_with($path, self::IMAGE_START);
    }

    public function xtestImageNoRedirect(): void
    {
        $file = 'zip://' . self::IMAGE_DIRECT . '#xl/drawings/_rels/drawing1.xml.rels';
        $contents = (string) file_get_contents($file);
        self::assertStringContainsString(
            'Target="' . self::IMAGE_START . '.png"',
            $contents
        );
        $reader = new XlsxReader();
        $reader->setAllowExternalImages(true)
            ->setIsWhiteListed(self::allowLocalhost(...));
        $spreadsheet = $reader->load(self::IMAGE_DIRECT);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertCount(1, $sheet->getDrawingCollection());
        $spreadsheet->disconnectWorksheets();
    }

    public function xtestImageRedirect(): void
    {
        $file = 'zip://' . self::IMAGE_REDIRECT . '#xl/drawings/_rels/drawing1.xml.rels';
        $contents = (string) file_get_contents($file);
        self::assertStringContainsString(
            'Target="' . self::IMAGE_START . '.php"',
            $contents
        );
        $reader = new XlsxReader();
        $reader->setAllowExternalImages(true)
            ->setIsWhiteListed(self::allowLocalhost(...));
        $spreadsheet = $reader->load(self::IMAGE_REDIRECT);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertCount(0, $sheet->getDrawingCollection());
        $spreadsheet->disconnectWorksheets();
    }

    public function testAll(): void
    {
        $this->xtestServer();
        $this->xtestReadFile();
        $this->xtestNew();
        $this->xtestImageNoRedirect();
        $this->xtestImageRedirect();
    }
}
