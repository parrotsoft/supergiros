<?php

namespace Mlopez\Supergiros;

use DOMDocument;
use DOMXPath;

class Supergiros
{
    const RESULTS_URL = 'https://supergirosatlantico.com.co/apuestas/';

    public function call($date, $loteria = '')
    {
        $html = $this->getResponse($date, $loteria);

        return $this->transform($html);
    }

    private function getResponse($date, $loteria = '')
    {
        $url = self::RESULTS_URL . '?' . http_build_query([
            'spg_nombre' => $loteria,
            'spg_fecha' => $date,
        ]);

        $headers = [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
        ];

        $response = '';

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPGET, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
            curl_setopt($ch, CURLOPT_ENCODING, '');
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

            $response = (string) curl_exec($ch);

            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($status >= 200 && $status < 400 && $response !== '') {
                break;
            }

            $response = '';

            if ($attempt === 0) {
                usleep(250000);
            }
        }

        return $response;
    }

    private function transform($htmlContent)
    {
        if (trim((string) $htmlContent) === '') {
            return [];
        }

        if (!preg_match('/<meta[^>]+charset\s*=/i', $htmlContent)) {
            $htmlContent = '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . $htmlContent;
        }

        $domdocument = new DOMDocument();

        $previous = libxml_use_internal_errors(true);
        $loaded = $domdocument->loadHTML($htmlContent);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return [];
        }

        $dom = new DOMXPath($domdocument);
        $table = $dom->query("//table[contains(@class, 'spg-tr-table-body')]");

        if ($table !== false && $table->length > 0) {
            return $this->transformTable($dom);
        }

        return $this->transformLegacyColumns($dom);
    }

    private function transformTable(DOMXPath $dom)
    {
        $rows = $dom->query("//tr[contains(@class, 'spg-tr-row')]");
        $response = [];

        if ($rows === false) {
            return $response;
        }

        foreach ($rows as $row) {
            $loteria = $this->cell($dom, $row, 'spg-tr-cell-lottery');

            if ($loteria === '') {
                continue;
            }

            $response[] = [
                'loteria' => $loteria,
                'fecha' => $this->cell($dom, $row, 'spg-tr-cell-date'),
                'resultados' => $this->cell($dom, $row, 'spg-tr-cell-result'),
                'serie' => $this->cell($dom, $row, 'spg-tr-cell-series'),
            ];
        }

        return $response;
    }

    private function transformLegacyColumns(DOMXPath $dom)
    {
        $nodeList = $dom->query("//*[starts-with(@class, 'colum')]");

        if ($nodeList === false || $nodeList->length < 4) {
            return [];
        }

        $values = [];

        for ($i = 0; $i < $nodeList->length - 1; $i++) {
            $values[] = $nodeList->item($i)->textContent;
        }

        $response = [];

        foreach (array_chunk($values, 4) as $row) {
            if (count($row) < 4) {
                continue;
            }

            $response[] = [
                'loteria' => $this->clean($row[0]),
                'fecha' => $this->clean($row[1]),
                'resultados' => $this->clean($row[2]),
                'serie' => $this->clean($row[3]),
            ];
        }

        return $response;
    }

    private function cell(DOMXPath $dom, $row, $class)
    {
        $cell = $dom->query(".//td[contains(@class, '" . $class . "')]", $row);

        if ($cell === false || $cell->length === 0) {
            return '';
        }

        return $this->clean($cell->item(0)->textContent);
    }

    private function clean($value)
    {
        $value = str_replace("\xc2\xa0", ' ', (string) $value);
        $collapsed = preg_replace('/\s+/u', ' ', $value);

        if ($collapsed === null) {
            $collapsed = preg_replace('/\s+/', ' ', $value);
        }

        return trim((string) $collapsed);
    }
}
