<?php

namespace App\Libraries;

/**
 * Generador vectorial SVG de códigos de barras Code 128B en PHP puro (ISO/IEC 15417).
 * - Dígito verificador exacto módulo 103.
 * - Sin dependencias externas, sin CDN y sin llamadas a APIs.
 */
class BarcodeService
{
    private const START_CODE_B = 104;
    private const STOP_CODE    = 106;

    /**
     * Patrones de ancho (bar, space, bar, space, bar, space) para valores 0..106.
     * Los valores 0..105 suman 11 módulos; el patrón STOP (106) suma 13 módulos.
     *
     * @var array<int, string>
     */
    private const PATRONES = [
        0   => '212222', 1   => '222122', 2   => '222221', 3   => '121223',
        4   => '121322', 5   => '131222', 6   => '122213', 7   => '122312',
        8   => '132212', 9   => '221213', 10  => '221312', 11  => '231212',
        12  => '112232', 13  => '122132', 14  => '122231', 15  => '113222',
        16  => '123122', 17  => '123221', 18  => '223211', 19  => '221132',
        20  => '221231', 21  => '213212', 22  => '223112', 23  => '312131',
        24  => '311222', 25  => '321122', 26  => '321221', 27  => '312212',
        28  => '322112', 29  => '322211', 30  => '212123', 31  => '212321',
        32  => '232121', 33  => '111323', 34  => '131123', 35  => '131321',
        36  => '112313', 37  => '132113', 38  => '132311', 39  => '211313',
        40  => '231113', 41  => '231311', 42  => '112133', 43  => '112331',
        44  => '132131', 45  => '113123', 46  => '113321', 47  => '133121',
        48  => '313121', 49  => '211331', 50  => '231131', 51  => '213113',
        52  => '213311', 53  => '213131', 54  => '311123', 55  => '311321',
        56  => '331121', 57  => '312113', 58  => '312311', 59  => '332111',
        60  => '314111', 61  => '221411', 62  => '431111', 63  => '111224',
        64  => '111422', 65  => '121124', 66  => '121421', 67  => '141122',
        68  => '141221', 69  => '112214', 70  => '112412', 71  => '122114',
        72  => '122411', 73  => '142112', 74  => '142211', 75  => '241211',
        76  => '221114', 77  => '413111', 78  => '241112', 79  => '134111',
        80  => '111242', 81  => '121142', 82  => '121241', 83  => '114212',
        84  => '124112', 85  => '124211', 86  => '411212', 87  => '421112',
        88  => '421211', 89  => '212141', 90  => '214121', 91  => '412121',
        92  => '111143', 93  => '111341', 94  => '131141', 95  => '114113',
        96  => '114311', 97  => '411113', 98  => '411311', 99  => '113141',
        100 => '114131', 101 => '311141', 102 => '411131', 103 => '211412',
        104 => '211214', 105 => '211232', 106 => '2331112',
    ];

    /**
     * Limpia el texto a caracteres imprimibles ASCII válidos para Code 128B (32..126).
     */
    public function sanitizarTexto(string $texto): string
    {
        $limpio = preg_replace('/[^\x20-\x7E]/', '', trim($texto)) ?? '';
        return $limpio !== '' ? $limpio : '00000000';
    }

    /**
     * Calcula el dígito verificador exacto módulo 103 para Code 128B.
     */
    public function calcularChecksum(string $texto): int
    {
        $limpio = $this->sanitizarTexto($texto);
        $suma   = self::START_CODE_B;
        $len    = strlen($limpio);

        for ($i = 0; $i < $len; $i++) {
            $valor = ord($limpio[$i]) - 32;
            $suma += $valor * ($i + 1);
        }

        return $suma % 103;
    }

    /**
     * Devuelve la secuencia de códigos [StartB, ...datos, Checksum, Stop].
     *
     * @return list<int>
     */
    public function codificarSecuencia(string $texto): array
    {
        $limpio = $this->sanitizarTexto($texto);
        $codes  = [self::START_CODE_B];
        $suma   = self::START_CODE_B;
        $len    = strlen($limpio);

        for ($i = 0; $i < $len; $i++) {
            $valor   = ord($limpio[$i]) - 32;
            $codes[] = $valor;
            $suma   += $valor * ($i + 1);
        }

        $codes[] = $suma % 103;
        $codes[] = self::STOP_CODE;

        return $codes;
    }

    /**
     * Genera un SVG vectorial limpio de Code 128B sin APIs externas ni fuentes dependientes.
     */
    public function generarSvgCode128B(string $texto, int $alturaPx = 38, int $moduloPx = 2, bool $mostrarTexto = false): string
    {
        $limpio  = $this->sanitizarTexto($texto);
        $codes   = $this->codificarSecuencia($limpio);
        $quiet   = 10; // zona silenciosa estándar de 10 módulos a cada lado
        $altura  = max(18, $alturaPx);
        $mod     = max(1, $moduloPx);
        $xMod    = $quiet;
        $rects   = [];

        foreach ($codes as $code) {
            $patron = self::PATRONES[$code];
            $pLen   = strlen($patron);
            for ($j = 0; $j < $pLen; $j++) {
                $anchoMod = (int) $patron[$j];
                if ($j % 2 === 0) {
                    $x = $xMod * $mod;
                    $w = $anchoMod * $mod;
                    $rects[] = '<rect x="' . $x . '" y="0" width="' . $w . '" height="' . $altura . '" fill="#111111"/>';
                }
                $xMod += $anchoMod;
            }
        }

        $totalMod  = $xMod + $quiet;
        $anchoSvg  = $totalMod * $mod;
        $altoTotal = $mostrarTexto ? ($altura + 14) : $altura;
        $labelEsc  = htmlspecialchars($limpio, ENT_QUOTES, 'UTF-8');

        $svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $anchoSvg . ' ' . $altoTotal . '" ';
        $svg .= 'role="img" aria-label="Código de barras ' . $labelEsc . '" shape-rendering="crispEdges" preserveAspectRatio="xMidYMid meet">';
        $svg .= '<rect x="0" y="0" width="' . $anchoSvg . '" height="' . $altoTotal . '" fill="#FFFFFF"/>';
        $svg .= implode('', $rects);
        if ($mostrarTexto) {
            $svg .= '<text x="' . ($anchoSvg / 2) . '" y="' . ($altura + 11) . '" text-anchor="middle" '
                . 'font-family="monospace, sans-serif" font-size="10" font-weight="700" fill="#1D1D1F">'
                . $labelEsc . '</text>';
        }
        $svg .= '</svg>';

        return $svg;
    }
}
