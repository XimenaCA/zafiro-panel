<?php
/**
 * Lee listas de precios (Excel .xlsx, CSV, Word .docx, texto; PDF llega ya como texto desde el navegador)
 * y saca renglones [texto, precio].
 */
if (!defined('ABSPATH')) {
    exit;
}

const ZP_PRECIO_RE = '/\$?\s*(\d{1,3}(?:[.,]\d{3})+|\d{4,8})(?:[.,]\d{1,2})?(?!\s*(?:ml|oz|gr|g\b))/i';

function zp_a_numero($s)
{
    if ($s === null || $s === '') {
        return null;
    }
    if (is_int($s) || is_float($s)) {
        return $s >= 1000 ? (int) round($s) : null;
    }
    $s = trim((string) $s);
    // número "puro" (450000 o 450000.5); ojo: "450.000" es separador de miles, no decimales
    if (preg_match('/^\d+(?:\.\d{1,2})?$/', $s)) {
        $n = (float) $s;
        return ($n >= 1000 && $n <= 20000000) ? (int) round($n) : null;
    }
    if (!preg_match(ZP_PRECIO_RE, $s, $m)) {
        return null;
    }
    $n = (int) preg_replace('/[.,]/', '', $m[1]);
    return ($n >= 1000 && $n <= 20000000) ? $n : null;
}

/** Número "puro" de una celda (140, 140.0, "140"), o null. */
function zp_numero_celda($c)
{
    if (is_int($c) || is_float($c)) {
        return (float) $c;
    }
    $s = trim((string) $c);
    return preg_match('/^\d+(?:\.\d+)?$/', $s) ? (float) $s : null;
}

/**
 * ¿La lista trae los precios en miles? (como la de la tienda: "140" = $140.000)
 * Se mira el último número de cada fila que tiene texto: si casi todos están entre 10 y 9.999, son miles.
 */
function zp_precios_en_miles($filas)
{
    $nums = [];
    foreach ($filas as $f) {
        $tiene_texto = false;
        $ultimo = null;
        foreach ($f as $c) {
            if (preg_match('/[a-záéíóúñ]{3,}/iu', (string) $c)) {
                $tiene_texto = true;
            } elseif (($n = zp_numero_celda($c)) !== null) {
                $ultimo = $n;
            }
        }
        if ($tiene_texto && $ultimo !== null) {
            $nums[] = $ultimo;
        }
    }
    if (count($nums) < 5) {
        return false;
    }
    $chicos = count(array_filter($nums, function ($n) {
        return $n >= 10 && $n < 10000;
    }));
    return $chicos / count($nums) >= 0.8;
}

function zp_fila_a_item($celdas, $miles = false)
{
    $textos = [];
    $precios = [];
    if ($miles) {
        foreach ($celdas as $c) {
            $s = trim((string) $c);
            if ($s === '') {
                continue;
            }
            if (preg_match('/[a-záéíóúñ]{2,}/iu', $s) || preg_match('/\d\s*(ml|oz)\b/i', $s)) {
                $textos[] = $s;
            } elseif (($n = zp_numero_celda($c)) !== null && $n >= 10 && $n < 10000) {
                $precios[] = (int) round($n * 1000);
            }
        }
        if (!$textos || !$precios) {
            return null;
        }
        return ['texto' => implode(' ', $textos), 'precio' => end($precios)];
    }
    $tamanos = ['30', '50', '75', '80', '90', '100', '125', '150', '200', '1000'];
    foreach ($celdas as $c) {
        $s = trim((string) $c);
        if ($s === '') {
            continue;
        }
        if (preg_match('/[a-záéíóúñ]{3,}/iu', $s) || preg_match('/\d\s*(ml|oz)\b/i', $s)) {
            $textos[] = $s;
        } elseif (($n = zp_a_numero($c)) !== null) {
            $precios[] = $n;
        } elseif (preg_match('/^\d{1,4}$/', $s)) {
            $textos[] = in_array($s, $tamanos, true) ? $s . 'ml' : $s;
        }
    }
    if (!$textos || !$precios) {
        return null;
    }
    return ['texto' => implode(' ', $textos), 'precio' => end($precios)];
}

function zp_linea_a_item($linea)
{
    $linea = trim($linea);
    if ($linea === '' || !preg_match_all(ZP_PRECIO_RE, $linea, $ms, PREG_OFFSET_CAPTURE)) {
        return null;
    }
    $ultimo = null;
    foreach ($ms[0] as $m) {
        if (zp_a_numero($m[0]) !== null) {
            $ultimo = $m;
        }
    }
    if (!$ultimo) {
        return null;
    }
    $texto = substr($linea, 0, $ultimo[1]) . ' ' . substr($linea, $ultimo[1] + strlen($ultimo[0]));
    $texto = trim(preg_replace('/[.…_·]{2,}/u', ' ', $texto), " -:|\t$.");
    $texto = zp_limpiar_bordes(preg_replace('/\s+/', ' ', $texto));
    if (!preg_match('/[a-záéíóúñ]/iu', $texto)) {
        return null;
    }
    return ['texto' => $texto, 'precio' => zp_a_numero($ultimo[0])];
}

function zp_filas_a_items($filas)
{
    $out = [];
    $miles = zp_precios_en_miles($filas);
    foreach ($filas as $f) {
        if ($it = zp_fila_a_item($f, $miles)) {
            $out[] = $it;
        }
    }
    return $out;
}

/** Quita viñetas, emojis y flechas del principio y del final ("✅ Sauvage 100ml ➡️" -> "Sauvage 100ml"). */
function zp_limpiar_bordes($s)
{
    $s = preg_replace('/^\s*\d{1,3}\s*[\.\)\-]\s+/u', '', $s); // "1. " o "2) "
    return trim(preg_replace('/^[^\p{L}\p{N}]+|[^\p{L}\p{N}\)]+$/u', '', $s));
}

/** "520k", "520 mil", "520mil" -> "520000" (así escriben muchos proveedores por WhatsApp). */
function zp_miles($linea)
{
    return preg_replace_callback('/(\d{1,4}(?:[.,]\d{1,3})?)\s*(?:k|mil|lucas)\b/iu', function ($m) {
        $n = (float) str_replace(',', '.', $m[1]);
        return (string) (int) round($n * 1000);
    }, $linea);
}

function zp_lineas_a_items($texto)
{
    $out = [];
    foreach (preg_split('/\r?\n/', zp_miles($texto)) as $l) {
        if ($it = zp_linea_a_item($l)) {
            $out[] = $it;
        }
    }
    return $out;
}

/* ---------- Excel (.xlsx) sin librerías: es un zip con XML ---------- */
function zp_leer_xlsx($ruta)
{
    return zp_filas_a_items(zp_xlsx_filas($ruta));
}

function zp_xlsx_filas($ruta)
{
    $zip = new ZipArchive();
    if ($zip->open($ruta) !== true) {
        throw new Exception('el archivo de Excel está dañado');
    }
    $compartidos = [];
    if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
        $sx = simplexml_load_string($xml);
        foreach ($sx->si as $si) {
            $t = '';
            if (isset($si->t)) {
                $t = (string) $si->t;
            }
            foreach ($si->r as $r) {
                $t .= (string) $r->t;
            }
            $compartidos[] = $t;
        }
    }
    $filas = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $nombre = $zip->getNameIndex($i);
        if (!preg_match('#^xl/worksheets/sheet\d+\.xml$#', $nombre)) {
            continue;
        }
        $sx = simplexml_load_string($zip->getFromIndex($i));
        foreach ($sx->sheetData->row as $row) {
            $fila = [];
            foreach ($row->c as $c) {
                $tipo = (string) $c['t'];
                if ($tipo === 's') {
                    $fila[] = $compartidos[(int) $c->v] ?? '';
                } elseif ($tipo === 'inlineStr') {
                    $fila[] = (string) $c->is->t;
                } else {
                    $v = (string) $c->v;
                    $fila[] = is_numeric($v) ? (float) $v : $v;
                }
            }
            $filas[] = $fila;
        }
    }
    $zip->close();
    return $filas;
}

/* ---------- Word (.docx): tablas y párrafos ---------- */
function zp_leer_docx($ruta)
{
    $zip = new ZipArchive();
    if ($zip->open($ruta) !== true) {
        throw new Exception('el archivo de Word está dañado');
    }
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    $dom = new DOMDocument();
    $dom->loadXML($xml, LIBXML_NONET);
    $xp = new DOMXPath($dom);
    $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    $filas = [];
    foreach ($xp->query('//w:tbl//w:tr') as $tr) {
        $fila = [];
        foreach ($xp->query('./w:tc', $tr) as $tc) {
            $fila[] = trim($tc->textContent);
        }
        $filas[] = $fila;
    }
    $items = zp_filas_a_items($filas);
    $texto = [];
    foreach ($xp->query('//w:body/w:p') as $p) {
        $texto[] = $p->textContent;
    }
    return array_merge($items, zp_lineas_a_items(implode("\n", $texto)));
}

function zp_leer_csv($ruta)
{
    $txt = file_get_contents($ruta);
    $txt = preg_replace('/^\xEF\xBB\xBF/', '', $txt);
    $primera = strtok($txt, "\n");
    $sep = substr_count($primera, ';') > substr_count($primera, ',') ? ';' : (substr_count($primera, "\t") ? "\t" : ',');
    $filas = [];
    foreach (preg_split('/\r?\n/', $txt) as $l) {
        if (trim($l) !== '') {
            $filas[] = str_getcsv($l, $sep);
        }
    }
    return zp_filas_a_items($filas);
}

/* ---------- Pedido: lista de lo que necesitamos (sin precios) ---------- */

/** De una fila o renglón saca el producto y, si viene, la cantidad (número suelto pequeño). */
function zp_pedido_item($celdas)
{
    $textos = [];
    $cantidad = null;
    $tamanos = ['30', '50', '75', '80', '90', '100', '125', '150', '200', '1000'];
    foreach ($celdas as $c) {
        $s = trim((string) $c);
        if ($s === '' || preg_match('/^(producto|referencia|nombre|perfume|cantidad|cant|unidades|ml|marca)s?$/i', $s)) {
            continue;
        }
        if (preg_match('/[a-záéíóúñ]{2,}/iu', $s) || preg_match('/\d\s*(ml|oz)\b/i', $s)) {
            $textos[] = $s;
        } elseif (preg_match('/^\d+(?:[.,]0+)?$/', $s)) {
            $n = (int) $s;
            if (in_array((string) $n, $tamanos, true) && $n >= 30) {
                $textos[] = $n . 'ml';
            } elseif ($n > 0 && $n <= 500 && $cantidad === null) {
                $cantidad = $n;
            }
        }
    }
    if (!$textos) {
        return null;
    }
    return ['texto' => trim(preg_replace('/\s+/', ' ', implode(' ', $textos))), 'cantidad' => $cantidad];
}

function zp_pedido_lineas($texto)
{
    $out = [];
    foreach (preg_split('/\r?\n/', $texto) as $l) {
        $l = zp_limpiar_bordes($l); // quita viñetas, emojis o "1. "
        if ($l === '') {
            continue;
        }
        // "2 x Sauvage 100ml" o "Sauvage 100ml x2"
        $cantidad = null;
        if (preg_match('/^(\d{1,3})\s*(?:x|und|unid|uds?)\b\s*/i', $l, $m)) {
            $cantidad = (int) $m[1];
            $l = substr($l, strlen($m[0]));
        } elseif (preg_match('/\s+(?:x\s*(\d{1,3})|(\d{1,3})\s*(?:und|unid|uds?)|(\d{1,2}))$/i', $l, $m)
            && !preg_match('/ml$/i', $l)) {
            // "x2", "3 und" o un número suelto de 1-2 cifras al final (100 o 200 al final se toman como ml)
            $cantidad = (int) ($m[1] ?: ($m[2] ?: $m[3]));
            $l = substr($l, 0, -strlen($m[0]));
        }
        if (preg_match('/[a-záéíóúñ]{2,}/iu', $l)) {
            $out[] = ['texto' => trim($l), 'cantidad' => $cantidad];
        }
    }
    return $out;
}

/** Lee la lista del pedido en cualquier formato. */
function zp_leer_pedido($nombre, $ruta_tmp, $texto_pdf = '')
{
    $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
    $filas = null;
    if ($ext === 'xlsx' || $ext === 'xlsm') {
        $filas = zp_xlsx_filas($ruta_tmp);
    } elseif ($ext === 'csv') {
        $txt = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($ruta_tmp));
        $primera = strtok($txt, "\n");
        $sep = substr_count($primera, ';') > substr_count($primera, ',') ? ';' : ',';
        $filas = array_map(function ($l) use ($sep) {
            return str_getcsv($l, $sep);
        }, array_filter(preg_split('/\r?\n/', $txt), 'trim'));
    } elseif ($ext === 'docx') {
        $zip = new ZipArchive();
        if ($zip->open($ruta_tmp) !== true) {
            throw new Exception('el archivo de Word está dañado');
        }
        $dom = new DOMDocument();
        $dom->loadXML($zip->getFromName('word/document.xml'), LIBXML_NONET);
        $zip->close();
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $filas = [];
        foreach ($xp->query('//w:tbl//w:tr') as $tr) {
            $filas[] = array_map(function ($tc) {
                return trim($tc->textContent);
            }, iterator_to_array($xp->query('./w:tc', $tr)));
        }
        $lineas = [];
        foreach ($xp->query('//w:body/w:p') as $p) {
            $lineas[] = $p->textContent;
        }
        $extra = zp_pedido_lineas(implode("\n", $lineas));
    } elseif ($ext === 'pdf') {
        return zp_pedido_lineas($texto_pdf);
    } elseif (in_array($ext, ['xls', 'doc'], true)) {
        throw new Exception('es un formato viejo: ábrelo y guárdalo como .' . ($ext === 'xls' ? 'xlsx' : 'docx'));
    } else {
        return zp_pedido_lineas(file_get_contents($ruta_tmp));
    }
    $out = [];
    foreach ($filas as $f) {
        if ($it = zp_pedido_item($f)) {
            $out[] = $it;
        }
    }
    return array_merge($out, $extra ?? []);
}

/**
 * Lee un archivo subido. $texto_pdf: texto que el navegador sacó del PDF (si era PDF).
 */
function zp_leer_lista($nombre, $ruta_tmp, $texto_pdf = '')
{
    $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
    switch ($ext) {
        case 'xlsx':
        case 'xlsm':
            return zp_leer_xlsx($ruta_tmp);
        case 'docx':
            return zp_leer_docx($ruta_tmp);
        case 'csv':
            return zp_leer_csv($ruta_tmp);
        case 'pdf':
            if (trim($texto_pdf) === '') {
                throw new Exception('no se pudo leer el PDF (puede ser una foto escaneada)');
            }
            return zp_lineas_a_items($texto_pdf);
        case 'xls':
        case 'doc':
            throw new Exception('es un formato viejo: ábrelo y guárdalo como .' . ($ext === 'xls' ? 'xlsx' : 'docx'));
        default:
            return zp_lineas_a_items(file_get_contents($ruta_tmp));
    }
}
