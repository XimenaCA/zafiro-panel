<?php
/**
 * Tarjeta de cumpleaños: toma el diseño de Canva y le escribe nombre, día y fecha límite.
 * Las letras vienen ya dibujadas (assets/letras, hechas con herramientas/hacer_letras.py con
 * Bebas Neue y Great Vibes), así que solo se necesita GD básico: funciona en cualquier servidor.
 */
if (!defined('ABSPATH')) {
    exit;
}

function zp_meses()
{
    return ['ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE'];
}

/** Una hoja de letras ya dibujadas. */
class ZP_Letras
{
    public $tam;
    private $hoja;
    private $glifos;

    public function __construct($nombre)
    {
        $base = ZP_DIR . 'assets/letras/' . $nombre;
        $datos = json_decode(file_get_contents($base . '.json'), true);
        $this->tam = $datos['tam'];
        $this->glifos = $datos['glifos'];
        $this->hoja = imagecreatefrompng($base . '.png');
        imagesavealpha($this->hoja, true);
    }

    private function glifo($c)
    {
        if (isset($this->glifos[$c])) {
            return $this->glifos[$c];
        }
        $simple = remove_accents($c);
        return $this->glifos[$simple] ?? $this->glifos[strtoupper($simple)] ?? null;
    }

    private function letras($texto)
    {
        return preg_split('//u', $texto, -1, PREG_SPLIT_NO_EMPTY);
    }

    /** Ancho del texto a un tamaño dado (px). */
    public function ancho($texto, $tam = null, $espaciado = 0)
    {
        $s = ($tam ?: $this->tam) / $this->tam;
        $w = 0;
        $n = 0;
        foreach ($this->letras($texto) as $c) {
            if ($g = $this->glifo($c)) {
                $w += $g['a'] * $s;
                $n++;
            }
        }
        return $w + $espaciado * max(0, $n - 1);
    }

    /** Escribe con la línea base en $y. */
    public function escribir($im, $x, $y, $texto, $tam = null, $espaciado = 0)
    {
        $s = ($tam ?: $this->tam) / $this->tam;
        foreach ($this->letras($texto) as $c) {
            $g = $this->glifo($c);
            if (!$g) {
                continue;
            }
            if (isset($g['w'])) {
                $dx = (int) round($x + $g['dx'] * $s);
                $dy = (int) round($y + $g['dy'] * $s);
                if ($s == 1) {
                    imagecopy($im, $this->hoja, $dx, $dy, $g['x'], $g['y'], $g['w'], $g['h']);
                } else {
                    imagecopyresampled($im, $this->hoja, $dx, $dy, $g['x'], $g['y'],
                        (int) ceil($g['w'] * $s), (int) ceil($g['h'] * $s), $g['w'], $g['h']);
                }
            }
            $x += $g['a'] * $s + $espaciado;
        }
    }

    public function centrado($im, $centro, $y, $texto, $tam = null, $espaciado = 0)
    {
        $this->escribir($im, $centro - $this->ancho($texto, $tam, $espaciado) / 2, $y, $texto, $tam, $espaciado);
    }

    public function partir($texto, $ancho_max)
    {
        $lineas = [];
        $actual = '';
        foreach (explode(' ', $texto) as $palabra) {
            $prueba = trim($actual . ' ' . $palabra);
            if ($actual === '' || $this->ancho($prueba) <= $ancho_max) {
                $actual = $prueba;
            } else {
                $lineas[] = $actual;
                $actual = $palabra;
            }
        }
        $lineas[] = $actual;
        return $lineas;
    }
}

/** Rellena la zona con el color crema del fondo (mediana del borde de la zona). */
function zp_tapar($im, $x0, $y0, $x1, $y1)
{
    $colores = [];
    for ($x = $x0; $x < $x1; $x += 7) {
        foreach ([$y0 - 4, $y1 + 4] as $y) {
            $c = imagecolorat($im, $x, $y);
            $colores[] = [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
        }
    }
    usort($colores, function ($a, $b) {
        return array_sum($a) - array_sum($b);
    });
    [$r, $g, $b] = $colores[intdiv(count($colores), 2)];
    imagefilledrectangle($im, $x0, $y0, $x1, $y1, imagecolorallocate($im, $r, $g, $b));
}

/**
 * $nombre: "Laura" · $cuando: "HOY" | "MAÑANA" | "ESTE LUNES" · $vence: DateTimeInterface · $destino: ruta .jpg
 */
function zp_generar_tarjeta($nombre, $cuando, $vence, $destino)
{
    if (!function_exists('imagecreatefromjpeg')) {
        throw new Exception('el servidor no tiene la librería de imágenes GD');
    }
    $centro = 874;
    $im = imagecreatefromjpeg(ZP_DIR . 'assets/tarjeta/base.jpg');
    imagealphablending($im, true);

    zp_tapar($im, 770, 270, 980, 370);    // "xxx" del nombre
    zp_tapar($im, 350, 470, 1450, 705);   // párrafo
    zp_tapar($im, 480, 1112, 1275, 1175); // fecha límite

    // Nombre en letra de firma, más pequeño si es largo
    $firma = new ZP_Letras('firma120');
    $nombre = mb_convert_case(trim($nombre), MB_CASE_TITLE, 'UTF-8');
    $tam = 120;
    while ($tam > 56 && $firma->ancho($nombre, $tam) > 760) {
        $tam -= 4;
    }
    $firma->centrado($im, $centro, 352, $nombre, $tam);

    // Párrafo
    $t58 = new ZP_Letras('titulo58');
    $texto = "SABEMOS QUE $cuando ES TU CUMPLEAÑOS, Y QUEREMOS AGRADECERTE POR ELEGIRNOS. DISFRUTA ESTE DETALLE PREPARADO ESPECIALMENTE PARA TI";
    foreach ($t58->partir($texto, 1060) as $i => $linea) {
        $t58->centrado($im, $centro, 528 + $i * 80, $linea);
    }

    // Fecha límite, con letras espaciadas como en el diseño
    $t46 = new ZP_Letras('titulo46');
    $linea = '*APROVECHA ANTES DEL ' . $vence->format('j') . ' DE ' . zp_meses()[(int) $vence->format('n') - 1] . ' DE ' . $vence->format('Y');
    $esp = 8;
    while ($esp > 2 && $t46->ancho($linea, null, $esp) > 960) {
        $esp--;
    }
    $t46->centrado($im, $centro, 1160, $linea, null, $esp);

    wp_mkdir_p(dirname($destino));
    imagejpeg($im, $destino, 88);
    imagedestroy($im);
    return $destino;
}
