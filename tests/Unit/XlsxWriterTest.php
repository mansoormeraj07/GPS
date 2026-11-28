<?php

namespace Tests\Unit;

use App\Reports\XlsxWriter;
use PHPUnit\Framework\TestCase;
use ZipArchive;

/** The home-made Excel writer produces a valid .xlsx (a ZIP of XML files). */
class XlsxWriterTest extends TestCase
{
    public function test_writes_a_valid_workbook(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        (new XlsxWriter)->write($path, 'Daily: report/x', 'Daily report <A & B>', ['Period: test', 'SIMULATED DATA'],
            ['Date', 'Vehicle', 'Distance (km)'], [['2026-10-29', 'DXB 1', 35.2], ['2026-10-30', "Bad\x01char", 12.5]], ['Total', null, 47.7]);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        foreach (['[Content_Types].xml', 'xl/workbook.xml', 'xl/styles.xml', 'xl/worksheets/sheet1.xml'] as $part) {
            $xml = $zip->getFromName($part);
            $this->assertNotFalse($xml, $part);
            $this->assertNotFalse(simplexml_load_string($xml), "$part is valid XML");
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        $this->assertStringContainsString('Daily report &lt;A &amp; B&gt;', $sheet);
        $this->assertStringContainsString('<v>35.2</v>', $sheet);   // numbers stay numbers
        $this->assertStringContainsString('Badchar', $sheet);       // invalid XML characters removed
    }
}
