<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

$fpdfPath = dirname(__DIR__) . '/Libs/fpdf/fpdf.php';
if (!is_file($fpdfPath)) {
    throw new RuntimeException('No se encontró FPDF en app/Libs/fpdf/fpdf.php. Descarga FPDF 1.86 y colócalo en esa ruta.');
}
require_once $fpdfPath;

class PdfReport extends \FPDF
{
    private array $config;
    private string $tituloReporte;
    private string $subtituloReporte;
    /** @var array{0:int,1:int,2:int} */
    private array $rgbPrimario;
    /** @var array{0:int,1:int,2:int} */
    private array $rgbSecundario;
    private ?string $logoPath = null;
    private bool $logoEsTemporal = false;
    private bool $enTabla = false;

    /** @var string[] */
    private array $tablaHeaders = [];
    /** @var float[] */
    private array $tablaWidths = [];
    /** @var string[] */
    private array $tablaAligns = [];

    public function __construct(
        string $tituloReporte,
        string $subtituloReporte = '',
        string $orientation = 'L',
        string $size = 'Letter'
    ) {
        parent::__construct($orientation, 'mm', $size);

        $this->config           = Theme::obtenerConfig();
        $this->tituloReporte    = $tituloReporte;
        $this->subtituloReporte = $subtituloReporte;
        $this->rgbPrimario      = self::hexARgb($this->config['color_primario'] ?? Theme::DEFAULT_PRIMARY);
        $this->rgbSecundario    = self::hexARgb($this->config['color_secundario'] ?? Theme::DEFAULT_SECONDARY);
        $this->prepararLogo();

        $this->AliasNbPages();
        $this->SetMargins(12.0, 12.0, 12.0);
        $this->SetAutoPageBreak(true, 16.0);
        $this->SetTitle($this->enc($tituloReporte));
        $this->SetAuthor($this->enc((string)($this->config['nombre_institucion'] ?? 'Colegio Martinie')));
    }

    public function __destruct()
    {
        if ($this->logoEsTemporal && $this->logoPath !== null && is_file($this->logoPath)) {
            @unlink($this->logoPath);
        }
    }

    public function Header()
    {
        $pageW   = $this->GetPageWidth();
        $marginL = $this->lMargin;
        $marginR = $this->rMargin;
        $usableW = $pageW - $marginL - $marginR;

        $this->SetFillColor($this->rgbSecundario[0], $this->rgbSecundario[1], $this->rgbSecundario[2]);
        $this->Rect(0.0, 0.0, $pageW, 28.0, 'F');

        $this->SetFillColor($this->rgbPrimario[0], $this->rgbPrimario[1], $this->rgbPrimario[2]);
        $this->Rect(0.0, 28.0, $pageW, 1.8, 'F');

        $textoX = $marginL;
        if ($this->logoPath !== null && is_file($this->logoPath)) {
            $this->SetFillColor(255, 255, 255);
            $this->Rect($marginL, 4.0, 20.0, 20.0, 'F');
            $this->Image($this->logoPath, $marginL + 1.5, 5.5, 17.0, 17.0);
            $textoX = $marginL + 24.0;
        }

        $nombreEscuela = mb_strtoupper((string)($this->config['nombre_institucion'] ?? 'COLEGIO MARTINIE'));
        $cct           = (string)($this->config['cct'] ?? '26PBH0123A');
        $ciclo         = (string)($this->config['ciclo_nombre'] ?? 'Sin ciclo activo');

        $this->SetTextColor(255, 255, 255);
        $this->SetXY($textoX, 5.5);
        $this->SetFont('Helvetica', 'B', 13);
        $this->Cell($usableW * 0.56, 6.5, $this->enc($nombreEscuela), 0, 1, 'L');

        $this->SetX($textoX);
        $this->SetFont('Helvetica', '', 8.5);
        $this->Cell($usableW * 0.56, 4.8, $this->enc("CCT: {$cct}  |  Ciclo Escolar: {$ciclo}"), 0, 1, 'L');

        $this->SetX($textoX);
        $this->SetFont('Helvetica', '', 8);
        $this->Cell($usableW * 0.56, 4.5, $this->enc('Sistema Integral de Seguimiento y Evaluación ABP'), 0, 0, 'L');

        $colDerX = $marginL + $usableW * 0.60;
        $colDerW = $usableW * 0.40;

        $this->SetXY($colDerX, 6.0);
        $this->SetFont('Helvetica', 'B', 11);
        $this->Cell($colDerW, 6.0, $this->enc($this->tituloReporte), 0, 1, 'R');

        if ($this->subtituloReporte !== '') {
            $this->SetX($colDerX);
            $this->SetFont('Helvetica', '', 8.5);
            $this->Cell($colDerW, 4.8, $this->enc($this->subtituloReporte), 0, 1, 'R');
        }

        $this->SetX($colDerX);
        $this->SetFont('Helvetica', '', 7.8);
        $this->Cell($colDerW, 4.5, $this->enc('Generado: ' . date('d/m/Y H:i')), 0, 1, 'R');

        $this->SetY(34.0);
        $this->SetTextColor(30, 41, 59);

        if ($this->enTabla && !empty($this->tablaHeaders)) {
            $this->dibujarEncabezadoTabla();
        }
    }

    public function Footer()
    {
        $pageW   = $this->GetPageWidth();
        $usableW = $pageW - $this->lMargin - $this->rMargin;

        $this->SetY(-12.5);
        $this->SetDrawColor(203, 213, 225);
        $this->Line($this->lMargin, $this->GetY(), $pageW - $this->rMargin, $this->GetY());

        $this->SetY(-10.5);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(100, 116, 139);

        $pieIzq = sprintf(
            '%s (CCT %s) — Reporte Oficial ABP',
            (string)($this->config['nombre_institucion'] ?? 'Colegio Martinie'),
            (string)($this->config['cct'] ?? '')
        );
        $this->Cell($usableW * 0.72, 5.0, $this->enc($pieIzq), 0, 0, 'L');
        $this->Cell($usableW * 0.28, 5.0, $this->enc('Página ' . $this->PageNo() . ' de {nb}'), 0, 0, 'R');
    }

    /**
     * @param array<int, array{label:string, value:string}> $kpis
     */
    public function renderKpis(array $kpis): void
    {
        if (empty($kpis)) {
            return;
        }
        $usableW = $this->GetPageWidth() - $this->lMargin - $this->rMargin;
        $gap     = 4.0;
        $count   = count($kpis);
        $boxW    = ($usableW - ($gap * ($count - 1))) / $count;
        $startY  = $this->GetY();

        foreach ($kpis as $idx => $kpi) {
            $x = $this->lMargin + ($idx * ($boxW + $gap));

            $this->SetFillColor(248, 250, 252);
            $this->SetDrawColor(203, 213, 225);
            $this->Rect($x, $startY, $boxW, 15.0, 'DF');

            $this->SetFillColor($this->rgbPrimario[0], $this->rgbPrimario[1], $this->rgbPrimario[2]);
            $this->Rect($x, $startY, 1.8, 15.0, 'F');

            $this->SetXY($x + 4.0, $startY + 2.0);
            $this->SetFont('Helvetica', 'B', 7.2);
            $this->SetTextColor(100, 116, 139);
            $this->Cell($boxW - 6.0, 4.0, $this->enc(mb_strtoupper($kpi['label'])), 0, 1, 'L');

            $this->SetX($x + 4.0);
            $this->SetFont('Helvetica', 'B', 11.5);
            $this->SetTextColor(30, 41, 59);
            $this->Cell($boxW - 6.0, 7.0, $this->enc($kpi['value']), 0, 0, 'L');
        }

        $this->SetY($startY + 19.0);
    }

    /**
     * @param string[] $headers
     * @param array<int, array<int, string|int|float|null>> $rows
     * @param float[] $weights Pesos relativos de cada columna (se ajustan automaticamente al ancho de la hoja)
     * @param string[] $aligns 'L', 'C' o 'R' por columna
     */
    public function renderTabla(array $headers, array $rows, array $weights = [], array $aligns = []): void
    {
        $cols    = count($headers);
        $usableW = $this->GetPageWidth() - $this->lMargin - $this->rMargin;

        if (count($weights) !== $cols) {
            $weights = array_fill(0, $cols, 1.0);
        }
        $sumaPesos = array_sum($weights);
        $widths    = [];
        foreach ($weights as $w) {
            $widths[] = ($w / ($sumaPesos > 0 ? $sumaPesos : 1.0)) * $usableW;
        }

        if (count($aligns) !== $cols) {
            $aligns = array_fill(0, $cols, 'L');
        }

        $this->tablaHeaders = $headers;
        $this->tablaWidths  = $widths;
        $this->tablaAligns  = $aligns;

        $this->enTabla = true;
        $this->dibujarEncabezadoTabla();

        if (empty($rows)) {
            $this->SetFont('Helvetica', 'I', 9);
            $this->SetTextColor(100, 116, 139);
            $this->SetFillColor(248, 250, 252);
            $this->SetDrawColor(203, 213, 225);
            $this->Cell($usableW, 10.0, $this->enc('No existen registros para mostrar con los criterios seleccionados.'), 1, 1, 'C', true);
            $this->enTabla = false;
            return;
        }

        $lineHeight = 5.2;
        foreach ($rows as $rowIdx => $row) {
            $this->SetFont('Helvetica', '', 8.3);
            $maxLines = 1;
            $textos   = [];

            for ($i = 0; $i < $cols; $i++) {
                $val = $this->enc((string)($row[$i] ?? ''));
                $textos[$i] = $val;
                $lines = $this->calcularLineas($widths[$i] - 2.0, $val);
                if ($lines > $maxLines) {
                    $maxLines = $lines;
                }
            }

            $rowH = max(7.0, ($maxLines * $lineHeight) + 2.4);
            if ($this->GetY() + $rowH > $this->PageBreakTrigger) {
                $this->AddPage($this->CurOrientation);
            }

            $esPar = ($rowIdx % 2) === 1;
            $this->SetFillColor($esPar ? 248 : 255, $esPar ? 250 : 255, $esPar ? 252 : 255);
            $this->SetDrawColor(226, 232, 240);
            $this->SetTextColor(30, 41, 59);

            $yInicio = $this->GetY();
            $xActual = $this->lMargin;

            for ($i = 0; $i < $cols; $i++) {
                $w = $widths[$i];
                $this->Rect($xActual, $yInicio, $w, $rowH, 'DF');
                $this->SetXY($xActual + 1.2, $yInicio + 1.2);
                $this->SetFont('Helvetica', $i === 0 ? 'B' : '', 8.2);
                $this->MultiCell($w - 2.4, $lineHeight, $textos[$i], 0, $aligns[$i]);
                $xActual += $w;
            }

            $this->SetXY($this->lMargin, $yInicio + $rowH);
        }

        $this->enTabla = false;
    }

    public function emitir(string $nombreArchivo): never
    {
        $limpio = preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreArchivo) ?: 'reporte.pdf';
        if (!str_ends_with(strtolower($limpio), '.pdf')) {
            $limpio .= '.pdf';
        }
        $this->Output('I', $limpio, true);
        exit;
    }

    /**
     * Atajo directo para generar un PDF tabular en 1 llamada desde cualquier Presenter.
     *
     * @param string[] $headers
     * @param array<int, array<int, string|int|float|null>> $rows
     * @param float[] $weights
     * @param string[] $aligns
     * @param array<int, array{label:string, value:string}> $kpis
     */
    public static function generarTabla(
        string $titulo,
        string $subtitulo,
        array $headers,
        array $rows,
        string $nombreArchivo,
        array $weights = [],
        array $aligns = [],
        array $kpis = [],
        string $orientation = 'L'
    ): never {
        $pdf = new self($titulo, $subtitulo, $orientation);
        $pdf->AddPage();
        if (!empty($kpis)) {
            $pdf->renderKpis($kpis);
        }
        $pdf->renderTabla($headers, $rows, $weights, $aligns);
        $pdf->emitir($nombreArchivo);
    }

    private function dibujarEncabezadoTabla(): void
    {
        $this->SetFillColor($this->rgbPrimario[0], $this->rgbPrimario[1], $this->rgbPrimario[2]);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor($this->rgbPrimario[0], $this->rgbPrimario[1], $this->rgbPrimario[2]);
        $this->SetFont('Helvetica', 'B', 8.5);

        $y = $this->GetY();
        $x = $this->lMargin;
        $h = 8.0;

        foreach ($this->tablaHeaders as $idx => $titulo) {
            $w = $this->tablaWidths[$idx];
            $this->SetXY($x, $y);
            $this->Cell($w, $h, $this->enc($titulo), 1, 0, $this->tablaAligns[$idx] ?? 'L', true);
            $x += $w;
        }
        $this->SetXY($this->lMargin, $y + $h);
        $this->SetTextColor(30, 41, 59);
    }

    private function calcularLineas(float $ancho, string $txt): int
    {
        $cw = $this->CurrentFont['cw'] ?? [];
        if ($ancho <= 0.0) {
            $ancho = $this->w - $this->rMargin - $this->x;
        }
        $wmax = ($ancho - 2.0 * $this->cMargin) * 1000.0 / $this->FontSize;
        $s    = str_replace("\r", '', $txt);
        $nb   = strlen($s);
        if ($nb > 0 && $s[$nb - 1] === "\n") {
            $nb--;
        }
        $sep = -1;
        $i   = 0;
        $j   = 0;
        $l   = 0.0;
        $nl  = 1;

        while ($i < $nb) {
            $c = $s[$i];
            if ($c === "\n") {
                $i++;
                $sep = -1;
                $j   = $i;
                $l   = 0.0;
                $nl++;
                continue;
            }
            if ($c === ' ') {
                $sep = $i;
            }
            $l += (float)($cw[$c] ?? 500);
            if ($l > $wmax) {
                if ($sep === -1) {
                    if ($i === $j) {
                        $i++;
                    }
                } else {
                    $i = $sep + 1;
                }
                $sep = -1;
                $j   = $i;
                $l   = 0.0;
                $nl++;
            } else {
                $i++;
            }
        }
        return $nl;
    }

    private function enc(string $texto): string
    {
        $convertido = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $texto);
        if ($convertido !== false) {
            return $convertido;
        }
        return mb_convert_encoding($texto, 'ISO-8859-1', 'UTF-8');
    }

    private function prepararLogo(): void
    {
        $publicDir = dirname(__DIR__, 2) . '/public';
        $logoUrl   = (string)($this->config['logo_url'] ?? '');
        $candidato = $logoUrl !== ''
            ? $publicDir . '/' . ltrim($logoUrl, '/')
            : $publicDir . '/assets/img/Logo_martinie.png';

        if (!is_file($candidato)) {
            $candidato = $publicDir . '/assets/img/Logo_martinie.png';
        }
        if (!is_file($candidato)) {
            return;
        }

        $info = @getimagesize($candidato);
        if ($info === false) {
            return;
        }
        $tipo = $info[2];

        if (function_exists('imagepng')) {
            $img = match ($tipo) {
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($candidato) : false,
                IMAGETYPE_PNG  => function_exists('imagecreatefrompng') ? @imagecreatefrompng($candidato) : false,
                IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($candidato) : false,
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
                    imageinterlace($lienzo, false);

                    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'martinie_logo_' . bin2hex(random_bytes(5)) . '.png';
                    if (imagepng($lienzo, $tmp)) {
                        $this->logoPath       = $tmp;
                        $this->logoEsTemporal = true;
                        imagedestroy($lienzo);
                        imagedestroy($img);
                        return;
                    }
                    imagedestroy($lienzo);
                }
                imagedestroy($img);
            }
        }

        if ($tipo === IMAGETYPE_PNG || $tipo === IMAGETYPE_JPEG) {
            $this->logoPath = $candidato;
        }
    }

    /** @return array{0:int,1:int,2:int} */
    private static function hexARgb(string $hex): array
    {
        $hex = ltrim(Theme::sanitizarHex($hex, Theme::DEFAULT_PRIMARY), '#');
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }
}