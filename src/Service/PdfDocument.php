<?php
declare(strict_types=1);

namespace App\Service;

require_once dirname(__DIR__) . '/Lib/fpdf/fpdf.php';

/**
 * Extension legere de FPDF : convertit les textes UTF-8 (accents francais)
 * vers l'encodage Windows-1252 attendu par les polices core.
 */
class PdfDocument extends \FPDF
{
    public function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '')
    {
        parent::Cell($w, $h, $this->convertir($txt), $border, $ln, $align, $fill, $link);
    }

    public function MultiCell($w, $h, $txt, $border = 0, $align = 'J', $fill = false)
    {
        parent::MultiCell($w, $h, $this->convertir($txt), $border, $align, $fill);
    }

    private function convertir($texte): string
    {
        $texte = (string) $texte;

        if ($texte === '') {
            return '';
        }

        $converti = @iconv('UTF-8', 'windows-1252//TRANSLIT', $texte);

        return $converti === false ? $texte : $converti;
    }
}
