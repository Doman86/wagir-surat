<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menulis file Excel (SpreadsheetML 2003, ekstensi .xls) tanpa dependency
 * tambahan. File dapat dibuka Microsoft Excel, LibreOffice, dan Google Sheets.
 */
class ExcelExporter
{
    public function download(string $filename, array $headings, array $rows): StreamedResponse
    {
        $xml = $this->build($headings, $rows);

        return response()->streamDownload(function () use ($xml) {
            echo $xml;
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    public function build(array $headings, array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>'."\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
            .' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
            .'<Styles>'
            .'<Style ss:ID="header"><Font ss:Bold="1"/><Interior ss:Color="#DCE9F7" ss:Pattern="Solid"/></Style>'
            .'</Styles>'
            .'<Worksheet ss:Name="Laporan"><Table>';

        $xml .= '<Row>';
        foreach ($headings as $heading) {
            $xml .= '<Cell ss:StyleID="header"><Data ss:Type="String">'.$this->escape((string) $heading).'</Data></Cell>';
        }
        $xml .= '</Row>';

        foreach ($rows as $row) {
            $xml .= '<Row>';
            foreach (array_values($row) as $value) {
                $isNumber = is_int($value) || is_float($value) || (is_string($value) && $value !== '' && is_numeric($value) && ! str_starts_with($value, '0'));
                $type = $isNumber ? 'Number' : 'String';
                $xml .= '<Cell><Data ss:Type="'.$type.'">'.$this->escape((string) $value).'</Data></Cell>';
            }
            $xml .= '</Row>';
        }

        $xml .= '</Table></Worksheet></Workbook>';

        return $xml;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
