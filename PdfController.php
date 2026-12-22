<?php
// PdfController.php

$autoloadPath = __DIR__ . '/vendor/autoload.php';
$tcpdfPath    = __DIR__ . '/vendor/tecnickcom/tcpdf/tcpdf.php';

if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
} elseif (file_exists($tcpdfPath)) {
    require_once $tcpdfPath;
} else {
    throw new Exception("TCPDF or vendor/autoload.php not found in " . __DIR__);
}

if (!class_exists('TCPDF') && file_exists($tcpdfPath)) {
    require_once $tcpdfPath;
}

class PdfController extends TCPDF {

    public function __construct($orientation = 'P', $unit = 'mm', $format = 'A4', $unicode = true, $encoding = 'UTF-8', $diskcache = false) {
        parent::__construct($orientation, $unit, $format, $unicode, $encoding, $diskcache);
        $this->setPrintHeader(false);
        $this->setPrintFooter(false);
    }

    public function addImage($x, $y, $file, $options = []) {
        if (empty($file)) {
            return;
        }

        $w = $options['width'] ?? 0;
        $h = $options['height'] ?? 0;

        if (substr($file, 0, 1) === '@') {
            $this->Image('@' . substr($file, 1), $x, $y, $w, $h, '', '', '', true, 300, '', false, false, 0, false, false, false);
        } elseif (file_exists($file)) {
            $this->Image($file, $x, $y, $w, $h, '', '', '', true, 300, '', false, false, 0, false, false, false);
        }
    }

    public function addText($x, $y, $text, $options = []) {
        $font     = $options['font'] ?? 'freeserif';
        $size     = $options['size'] ?? 10;
        $style    = $options['style'] ?? '';
        $color    = $options['color'] ?? [0, 0, 0];
        $maxWidth = $options['maxwidth'] ?? 0;
        $rotation = $options['rotation'] ?? 0;

        $this->SetFont($font, $style, $size);
        $this->SetTextColor($color[0] ?? 0, $color[1] ?? 0, $color[2] ?? 0);

        if ($rotation != 0) {
            $this->StartTransform();
            $this->Rotate($rotation, $x, $y);
        }

        $this->SetXY($x, $y);
        if ($maxWidth > 0) {
            $this->Cell($maxWidth, 0, (string)$text, 0, 0, 'L', false, '', 0, false, 'T', 'M');
        } else {
            $this->Write(0, (string)$text);
        }

        if ($rotation != 0) {
            $this->StopTransform();
        }
    }

    public function addQrCode($x, $y, $data, $options = []) {
        $size  = $options['size'] ?? 15;
        $style = [
            'border'        => 0,
            'vpadding'      => 'auto',
            'hpadding'      => 'auto',
            'fgcolor'       => [0, 0, 0],
            'bgcolor'       => [255, 255, 255],
            'module_width'  => 1,
            'module_height' => 1
        ];
        $this->write2DBarcode((string)$data, 'QRCODE,M', $x, $y, $size, $size, $style, 'N');
    }
}