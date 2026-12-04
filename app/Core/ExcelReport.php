<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use ZipArchive;

class ExcelReport
{
    /**
     * @param string[] $headers
     * @param array<int, array<int, string|int|float|null>> $rows
     */
    public static function descargar(
        string $tituloReporte,
        string $nombreHoja,
        array $headers,
        array $rows,
        string $nombreArchivo
    ): never {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión ZipArchive de PHP no está habilitada en el servidor.');
        }

        $config     = Theme::obtenerConfig();
        $nombreInst = (string)($config['nombre_institucion'] ?? 'Colegio Martinie');
        $cct        = (string)($config['cct'] ?? '26PBH0123A');
        $ciclo      = (string)($config['ciclo_nombre'] ?? 'Sin ciclo activo');
        $primHex    = ltrim(Theme::sanitizarHex($config['color_primario'] ?? null, Theme::DEFAULT_PRIMARY), '#');
        $secHex     = ltrim(Theme::sanitizarHex($config['color_secundario'] ?? null, Theme::DEFAULT_SECONDARY), '#');

        $hojaSegura = preg_replace('/[\[\]:*?\/\\\\]/', '', trim($nombreHoja)) ?: 'Reporte';
        $hojaSegura = mb_substr($hojaSegura, 0, 31);

        $logoInfo = self::prepararLogoPng($config);
        $tieneLogo = $logoInfo !== null;

        $tmpZip = tempnam(sys_get_temp_dir(), 'martinie_xlsx_');
        if ($tmpZip === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpZip);
            throw new RuntimeException('No se pudo inicializar el paquete XLSX.');
        }

        $zip->addFromString('[Content_Types].xml', self::xmlContentTypes($tieneLogo));
        $zip->addFromString('_rels/.rels', self::xmlRootRels());
        $zip->addFromString('xl/workbook.xml', self::xmlWorkbook($hojaSegura));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::xmlWorkbookRels());
        $zip->addFromString('xl/styles.xml', self::xmlStyles($primHex, $secHex));
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            self::xmlSheet($nombreInst, $cct, $ciclo, $tituloReporte, $headers, $rows, $tieneLogo)
        );

        if ($tieneLogo) {
            $zip->addFromString('xl/media/logo.png', $logoInfo['bytes']);
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', self::xmlSheetRels());
            $zip->addFromString('xl/drawings/drawing1.xml', self::xmlDrawing($logoInfo['w'], $logoInfo['h']));
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', self::xmlDrawingRels());
        }

        $zip->close();

        $limpio = preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreArchivo) ?: 'reporte.xlsx';
        if (!str_ends_with(strtolower($limpio), '.xlsx')) {
            $limpio .= '.xlsx';
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $limpio . '"');
        header('Content-Length: ' . (string)filesize($tmpZip));
        header('Cache-Control: max-age=0');
        header('X-Content-Type-Options: nosniff');

        readfile($tmpZip);
        @unlink($tmpZip);
        exit;
    }

    /**
     * @param string[] $headers
     * @param array<int, array<int, string|int|float|null>> $rows
     */
    private static function xmlSheet(
        string $nombreInst,
        string $cct,
        string $ciclo,
        string $tituloReporte,
        array $headers,
        array $rows,
        bool $tieneLogo
    ): string {
        $colCount = max(2, count($headers));
        $lastCol  = self::colLetra($colCount);

        $widths = [];
        for ($i = 0; $i < $colCount; $i++) {
            $maxLen = mb_strlen((string)($headers[$i] ?? ''));
            foreach ($rows as $row) {
                $len = mb_strlen((string)($row[$i] ?? ''));
                if ($len > $maxLen) {
                    $maxLen = $len;
                }
            }
            $w = min(46, max(14, $maxLen + 4));
            if ($i === 0 && $tieneLogo) {
                $w = max(16, $w);
            }
            $widths[$i + 1] = $w;
        }

        $colsXml = '<cols>';
        foreach ($widths as $idx => $w) {
            $colsXml .= '<col min="' . $idx . '" max="' . $idx . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $startBannerCol = $tieneLogo ? 2 : 1;
        $bannerLines = [
            1 => ['text' => mb_strtoupper($nombreInst), 'style' => 1, 'ht' => 24],
            2 => ['text' => "CCT: {$cct}  |  Ciclo Escolar: {$ciclo}", 'style' => 2, 'ht' => 19],
            3 => ['text' => $tituloReporte, 'style' => 2, 'ht' => 19],
            4 => ['text' => 'Generado el ' . date('d/m/Y H:i') . ' — Sistema Integral ABP', 'style' => 2, 'ht' => 18],
        ];

        $sheetData = '<sheetData>';

        foreach ($bannerLines as $rNum => $info) {
            $sheetData .= '<row r="' . $rNum . '" ht="' . $info['ht'] . '" customHeight="1">';
            for ($c = 1; $c <= $colCount; $c++) {
                $ref = self::colLetra($c) . $rNum;
                if ($c === $startBannerCol) {
                    $sheetData .= self::celdaTexto($ref, $info['text'], $info['style']);
                } else {
                    $sheetData .= '<c r="' . $ref . '" s="8"/>';
                }
            }
            $sheetData .= '</row>';
        }

        $sheetData .= '<row r="5" ht="8" customHeight="1"/>';

        $sheetData .= '<row r="6" ht="24" customHeight="1">';
        for ($i = 0; $i < $colCount; $i++) {
            $ref = self::colLetra($i + 1) . '6';
            $sheetData .= self::celdaTexto($ref, (string)($headers[$i] ?? ''), 3);
        }
        $sheetData .= '</row>';

        $rNum = 7;
        foreach ($rows as $rowIdx => $row) {
            $esZebra = ($rowIdx % 2) === 1;
            $sheetData .= '<row r="' . $rNum . '">';
            for ($i = 0; $i < $colCount; $i++) {
                $ref   = self::colLetra($i + 1) . $rNum;
                $valor = self::sanitizarFormula((string)($row[$i] ?? ''));
                $style = ($i === 0) ? ($esZebra ? 7 : 6) : ($esZebra ? 5 : 4);
                $sheetData .= self::celdaTexto($ref, $valor, $style);
            }
            $sheetData .= '</row>';
            $rNum++;
        }

        $sheetData .= '</sheetData>';

        $lastDataRow = max(6, $rNum - 1);
        $autoFilter  = '<autoFilter ref="A6:' . $lastCol . $lastDataRow . '"/>';

        // Merges del banner
        $merges = [];
        if ($tieneLogo) {
            $merges[] = '<mergeCell ref="A1:A4"/>';
            for ($r = 1; $r <= 4; $r++) {
                $merges[] = '<mergeCell ref="B' . $r . ':' . $lastCol . $r . '"/>';
            }
        } else {
            for ($r = 1; $r <= 4; $r++) {
                $merges[] = '<mergeCell ref="A' . $r . ':' . $lastCol . $r . '"/>';
            }
        }
        $mergeXml   = '<mergeCells count="' . count($merges) . '">' . implode('', $merges) . '</mergeCells>';
        $drawingXml = $tieneLogo ? '<drawing r:id="rId1"/>' : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="6" topLeftCell="A7" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="19"/>'
            . $colsXml
            . $sheetData
            . $autoFilter
            . $mergeXml
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . $drawingXml
            . '</worksheet>';
    }

    private static function celdaTexto(string $ref, string $valor, int $styleId): string
    {
        $limpio = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $valor) ?? $valor;
        $esc    = htmlspecialchars($limpio, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<c r="' . $ref . '" t="inlineStr" s="' . $styleId . '"><is><t xml:space="preserve">' . $esc . '</t></is></c>';
    }

    private static function sanitizarFormula(string $valor): string
    {
        if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $valor;
        }
        return $valor;
    }

    private static function colLetra(int $num): string
    {
        $letra = '';
        while ($num > 0) {
            $mod   = ($num - 1) % 26;
            $letra = chr(65 + $mod) . $letra;
            $num   = intdiv($num - 1, 26);
        }
        return $letra;
    }

    private static function xmlStyles(string $primHex, string $secHex): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="5">'
            . '<font><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FFF1F5F9"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF' . $secHex . '"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF' . $primHex . '"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="9">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="2" borderId="0" xfId="0" applyFill="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private static function xmlContentTypes(bool $tieneLogo): string
    {
        $extraDefault  = $tieneLogo ? '<Default Extension="png" ContentType="image/png"/>' : '';
        $extraOverride = $tieneLogo ? '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>' : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . $extraDefault
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $extraOverride
            . '</Types>';
    }

    private static function xmlRootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function xmlWorkbook(string $nombreHoja): string
    {
        $esc = htmlspecialchars($nombreHoja, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $esc . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private static function xmlWorkbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function xmlSheetRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>'
            . '</Relationships>';
    }

    private static function xmlDrawingRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/logo.png"/>'
            . '</Relationships>';
    }

    private static function xmlDrawing(int $wPx, int $hPx): string
    {
        $scale = min(96 / max(1, $wPx), 74 / max(1, $hPx), 1.0);
        $cx    = (int)round($wPx * $scale * 9525);
        $cy    = (int)round($hPx * $scale * 9525);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" '
            . 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<xdr:oneCellAnchor>'
            . '<xdr:from><xdr:col>0</xdr:col><xdr:colOff>95250</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>66675</xdr:rowOff></xdr:from>'
            . '<xdr:ext cx="' . $cx . '" cy="' . $cy . '"/>'
            . '<xdr:pic>'
            . '<xdr:nvPicPr><xdr:cNvPr id="2" name="Logo Institucional"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>'
            . '<xdr:blipFill><a:blip r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
            . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr>'
            . '</xdr:pic>'
            . '<xdr:clientData/>'
            . '</xdr:oneCellAnchor>'
            . '</xdr:wsDr>';
    }

    /** @return array{bytes:string, w:int, h:int}|null */
    private static function prepararLogoPng(array $config): ?array
    {
        $publicDir = dirname(__DIR__, 2) . '/public';
        $logoUrl   = (string)($config['logo_url'] ?? '');
        $candidato = $logoUrl !== ''
            ? $publicDir . '/' . ltrim($logoUrl, '/')
            : $publicDir . '/assets/img/Logo_martinie.png';

        if (!is_file($candidato)) {
            $candidato = $publicDir . '/assets/img/Logo_martinie.png';
        }
        if (!is_file($candidato)) {
            return null;
        }

        $info = @getimagesize($candidato);
        if ($info === false) {
            return null;
        }

        if (function_exists('imagepng')) {
            $img = match ($info[2]) {
                IMAGETYPE_PNG  => function_exists('imagecreatefrompng') ? @imagecreatefrompng($candidato) : false,
                IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($candidato) : false,
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($candidato) : false,
                default        => false,
            };

            if ($img !== false) {
                $w = imagesx($img);
                $h = imagesy($img);
                $lienzo = imagecreatetruecolor($w, $h);
                if ($lienzo !== false) {
                    $blanco = imagecolorallocate($lienzo, 255, 255, 255);
                    imagefilledrectangle($lienzo, 0, 0, $w, $h, $blanco);
                    imagecopy($lienzo, $img, 0, 0, 0, 0, $w, $h);

                    ob_start();
                    imagepng($lienzo);
                    $bytes = ob_get_clean();
                    imagedestroy($lienzo);
                    imagedestroy($img);

                    if (is_string($bytes) && $bytes !== '') {
                        return ['bytes' => $bytes, 'w' => $w, 'h' => $h];
                    }
                } else {
                    imagedestroy($img);
                }
            }
        }

        if ($info[2] === IMAGETYPE_PNG) {
            $raw = @file_get_contents($candidato);
            if (is_string($raw) && $raw !== '') {
                return ['bytes' => $raw, 'w' => (int)$info[0], 'h' => (int)$info[1]];
            }
        }

        return null;
    }
}