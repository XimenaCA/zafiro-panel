<?php
/**
 * Reconoce el mismo perfume escrito de formas distintas y saca el mejor precio entre proveedores.
 */
if (!defined('ABSPATH')) {
    exit;
}

function zp_variantes()
{
    // palabras que cambian de producto: si una lista dice "intense" y otra no, NO son el mismo
    static $v = null;
    if ($v === null) {
        $v = array_flip(explode(' ', 'intense intenso elixir absolu absolute extreme sport black noir night nuit blue bleu gold red rouge rose pink white blanc silver platinum prive privee royal vip pour le la fresh aqua acqua light summer limited collector edition party wild sexy intensely oud tobacco eros flame profumo profondo lumiere sensual dark deep pure max blush'));
    }
    return $v;
}

function zp_sinonimos()
{
    return [
        '/\beau de parfum\b|\bedparfum\b|\be d p\b|\bedp\b/' => ' edp ',
        '/\beau de toilette\b|\be d t\b|\bedt\b/' => ' edt ',
        '/\beau de cologne\b|\bedc\b|\bcolonia\b/' => ' cologne ',
        '/\bextrait de parfum\b|\bextrait\b/' => ' extrait ',
        '/\bpour homme\b|\bfor men\b|\bhombre\b|\bcaballero\b|\bmasculino\b|\bmen\b|\bhomme\b|\bh\b/' => ' men ',
        '/\bpour femme\b|\bfor women\b|\bfor her\b|\bmujer\b|\bdama\b|\bfemenino\b|\bwomen\b|\bfemme\b|\bm\b/' => ' women ',
        '/\btester\b|\bprobador\b|\btestr\b/' => ' tester ',
        '/\bintenso\b/' => ' intense ',
        '/\bnro\b|\bnumber\b|\bn°/' => ' no ',
    ];
}

function zp_relleno()
{
    static $r = null;
    if ($r === null) {
        $r = array_flip(explode(' ', 'perfume fragancia de del for by the x original caja sellado sellada con y and spray vaporizador vapo unisex ref referencia nuevo new a en el los las un una set estuche precio und unidad'));
    }
    return $r;
}

/** marca -> formas en que la escriben los proveedores (se puede ampliar en Ajustes). */
function zp_marcas()
{
    $base = [
        'carolina herrera' => ['carolina herrera', 'c herrera', 'ch'],
        'calvin klein' => ['calvin klein', 'c klein', 'ck'],
        'dior' => ['christian dior', 'dior'],
        'armani' => ['giorgio armani', 'armani', 'emporio armani'],
        'paco rabanne' => ['paco rabanne', 'rabanne'],
        'jean paul gaultier' => ['jean paul gaultier', 'jean paul', 'jpg', 'gaultier'],
        'versace' => ['versace', 'gianni versace'],
        'dolce gabbana' => ['dolce and gabbana', 'dolce gabbana', 'd and g', 'dyg', 'd g'],
        'yves saint laurent' => ['yves saint laurent', 'ysl', 'saint laurent'],
        'hugo boss' => ['hugo boss', 'boss'],
        'lancome' => ['lancome'], 'chanel' => ['chanel'], 'gucci' => ['gucci'], 'prada' => ['prada'],
        'valentino' => ['valentino'], 'givenchy' => ['givenchy'], 'burberry' => ['burberry'],
        'montblanc' => ['mont blanc', 'montblanc'], 'azzaro' => ['azzaro'],
        'tommy hilfiger' => ['tommy hilfiger', 'tommy'], 'lacoste' => ['lacoste'],
        'bvlgari' => ['bvlgari', 'bulgari'], 'moschino' => ['moschino'],
        'issey miyake' => ['issey miyake', 'issey'], 'kenzo' => ['kenzo'],
        'ralph lauren' => ['ralph lauren', 'polo ralph lauren'], 'tom ford' => ['tom ford'], 'creed' => ['creed'],
        'victoria secret' => ['victorias secret', 'victoria secret', 'vs'], 'ariana grande' => ['ariana grande'],
        'lattafa' => ['lattafa'], 'afnan' => ['afnan'], 'armaf' => ['armaf'], 'rasasi' => ['rasasi'],
        'al haramain' => ['al haramain'], 'maison alhambra' => ['maison alhambra', 'alhambra'], 'rayhaan' => ['rayhaan'],
        'antonio banderas' => ['antonio banderas', 'banderas'], 'nautica' => ['nautica'], 'davidoff' => ['davidoff'],
        'ferrari' => ['ferrari'], 'mancera' => ['mancera'], 'montale' => ['montale'],
        'parfums de marly' => ['parfums de marly', 'parfum de marly', 'pdm', 'de marly', 'marly'],
        'xerjoff' => ['xerjoff'], 'initio' => ['initio'],
        'zadig voltaire' => ['zadig and voltaire', 'zadig voltaire', 'zadig'],
        'viktor rolf' => ['viktor and rolf', 'viktor rolf', 'v and r'], 'mugler' => ['thierry mugler', 'mugler'],
        'hermes' => ['hermes'], 'cartier' => ['cartier'], 'narciso rodriguez' => ['narciso rodriguez', 'narciso'],
        'marc jacobs' => ['marc jacobs'], 'britney spears' => ['britney spears'], 'jo malone' => ['jo malone'],
        'nina ricci' => ['nina ricci'],
    ];
    // marcas agregadas en Ajustes: una por renglón, "Marca: alias1, alias2"
    foreach (preg_split('/\r?\n/', (string) get_option('zp_marcas_extra', '')) as $linea) {
        if (strpos($linea, ':') === false) {
            continue;
        }
        [$m, $al] = array_map('trim', explode(':', $linea, 2));
        $m = zp_limpiar($m);
        if ($m === '') {
            continue;
        }
        $alias = array_filter(array_map('zp_limpiar', explode(',', $al)));
        $base[$m] = array_values(array_unique(array_merge($base[$m] ?? [], [$m], $alias)));
    }
    return $base;
}

function zp_alias()
{
    static $alias = null;
    if ($alias === null) {
        $alias = [];
        foreach (zp_marcas() as $m => $als) {
            foreach ($als as $a) {
                $alias[] = [$a, $m];
            }
        }
        usort($alias, function ($x, $y) {
            return strlen($y[0]) - strlen($x[0]);
        });
    }
    return $alias;
}

function zp_limpiar($s)
{
    $s = strtolower(remove_accents((string) $s));
    $s = str_replace(['&', "'", '’'], [' and ', '', ''], $s);
    return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]+/', ' ', $s)));
}

function zp_mililitros($texto)
{
    $t = strtolower(remove_accents((string) $texto));
    if (preg_match('/(\d+(?:[.,]\d+)?)\s*(ml|mls|mililitros|cc)\b/', $t, $m)) {
        return (int) round((float) str_replace(',', '.', $m[1]));
    }
    if (preg_match('/(\d+(?:[.,]\d+)?)\s*(oz|onzas|fl\.?\s*oz)\b/', $t, $m)) {
        $oz = (float) str_replace(',', '.', $m[1]);
        $tabla = ['1' => 30, '1.7' => 50, '2.5' => 75, '3' => 90, '3.3' => 100, '3.4' => 100, '4.2' => 125, '5' => 150, '6.7' => 200, '6.8' => 200];
        $k = rtrim(rtrim(number_format($oz, 1, '.', ''), '0'), '.');
        return $tabla[$k] ?? (int) round($oz * 29.57);
    }
    if (preg_match('/\b(\d+(?:[.,]\d+)?)\s*(l|lt|litro|litros)\b/', $t, $m)) {
        return (int) round((float) str_replace(',', '.', $m[1]) * 1000);
    }
    // Onzas sin la palabra "oz", como en la lista de la tienda: "SAUVAGE 3.4", "ANIMALE 6.8"
    if (preg_match('/(?<![\d.,])(\d[.,]\d)(?![\d.,])/', $t, $m)) {
        $ml = zp_onzas()[str_replace(',', '.', $m[1])] ?? null;
        if ($ml) {
            return $ml;
        }
    }
    return null;
}

/** Onzas que se usan en perfumería -> ml del frasco. */
function zp_onzas()
{
    return ['1.0' => 30, '1.2' => 35, '1.6' => 50, '1.7' => 50, '2.0' => 60, '2.2' => 65, '2.3' => 70, '2.5' => 75,
            '2.7' => 80, '2.8' => 85, '3.0' => 90, '3.3' => 100, '3.4' => 100, '3.5' => 100, '3.6' => 100, '3.7' => 110,
            '4.0' => 120, '4.2' => 125, '5.0' => 150, '5.1' => 150, '5.8' => 170, '6.7' => 200, '6.8' => 200, '8.0' => 240];
}

/** Ficha comparable de un texto de producto. */
function zp_normalizar($texto)
{
    $t = strtolower(remove_accents((string) $texto));
    $ml = zp_mililitros($t);
    // Estuche (perfume + otras cositas): "x3", "* 3", "set", "kit", "estuche", "coffret"
    $estuche = (bool) preg_match('/(\*|\bx)\s*[2-9](?![\d.,])(?!\s*(ml|oz|cc)\b)|\b(estuche|estuches|set|kit|coffret|gift)\b/', $t);
    $t = preg_replace('/(\*|\bx)\s*[2-9](?![\d.,])(?!\s*(ml|oz|cc)\b)/', ' ', $t);
    $t = preg_replace('/(\d+(?:[.,]\d+)?)\s*(ml|mls|mililitros|cc|oz|onzas|fl\.?\s*oz|l|lt|litros?)\b/', ' ', $t);
    // quita el tamaño en onzas sin "oz" (3.4, 6.8...) para que no cuente como número del nombre
    $t = preg_replace_callback('/(?<![\d.,])(\d[.,]\d)(?![\d.,])/', function ($m) {
        return isset(zp_onzas()[str_replace(',', '.', $m[1])]) ? ' ' : $m[0];
    }, $t);
    $t = preg_replace('/\btt\b/', ' tester ', $t); // "TT" = tester en las listas
    $t = str_replace(['&', "'", '’', '´', '.'], [' and ', '', '', '', ' '], $t);
    foreach (zp_sinonimos() as $patron => $cambio) {
        $t = preg_replace($patron, $cambio, $t);
    }
    $t = ' ' . trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]+/', ' ', $t))) . ' ';
    $marca = null;
    foreach (zp_alias() as [$a, $m]) {
        if (strpos($t, " $a ") !== false) {
            $marca = $marca ?: $m;
            $t = str_replace(" $a ", ' ', $t);
        }
    }
    $relleno = zp_relleno();
    $tokens = array_values(array_filter(explode(' ', $t), function ($w) use ($relleno) {
        return $w !== '' && !isset($relleno[$w]);
    }));
    $conc = null;
    $genero = null;
    $tester = false;
    $nucleo = [];
    $variantes = [];
    $numeros = [];
    $vars = zp_variantes();
    foreach ($tokens as $w) {
        if (in_array($w, ['edp', 'edt', 'cologne', 'extrait', 'parfum'], true)) {
            $conc = $conc ?: $w;
        } elseif ($w === 'men' || $w === 'women') {
            $genero = $genero ?: $w;
        } elseif ($w === 'tester') {
            $tester = true;
        } else {
            $nucleo[] = $w;
            if (isset($vars[$w])) {
                $variantes[$w] = 1;
            }
            if (ctype_digit($w)) {
                $numeros[$w] = 1;
            }
        }
    }
    $nucleo = array_values(array_diff($nucleo, ['estuches', 'kit', 'coffret', 'gift']));
    if ($estuche) {
        $variantes['estuche'] = 1; // un estuche nunca es el mismo producto que el perfume solo
    }
    $orden = $nucleo;
    sort($orden);
    ksort($variantes);
    ksort($numeros);
    return [
        'nucleo' => implode(' ', $orden),
        'marca' => $marca,
        'ml' => $ml,
        'conc' => $conc,
        'genero' => $genero,
        'tester' => $tester,
        'variantes' => implode(',', array_keys($variantes)),
        'numeros' => implode(',', array_keys($numeros)),
    ];
}

/** Parecido 0-100 entre dos textos con las palabras ordenadas (igual que token_sort_ratio). */
function zp_parecido($a, $b)
{
    $total = strlen($a) + strlen($b);
    if ($total === 0) {
        return 100.0;
    }
    return (1 - levenshtein($a, $b, 1, 2, 1) / $total) * 100;
}

function zp_mismo($a, $b, $umbral = 88)
{
    if ($a['ml'] && $b['ml'] && $a['ml'] !== $b['ml']) {
        return false;
    }
    if ($a['tester'] !== $b['tester']) {
        return false;
    }
    if ($a['marca'] && $b['marca'] && $a['marca'] !== $b['marca']) {
        return false;
    }
    if ($a['conc'] && $b['conc'] && $a['conc'] !== $b['conc']) {
        return false;
    }
    if ($a['genero'] && $b['genero'] && $a['genero'] !== $b['genero']) {
        return false;
    }
    if ($a['variantes'] !== $b['variantes'] || $a['numeros'] !== $b['numeros']) {
        return false;
    }
    if ($a['nucleo'] === '' || $b['nucleo'] === '') {
        return false;
    }
    return zp_parecido($a['nucleo'], $b['nucleo']) >= $umbral;
}

/**
 * $listas: ['Victor' => [['texto'=>..., 'precio'=>...], ...], ...]
 * Devuelve [['nombre','ml','precios'=>[prov=>precio],'mejor','proveedor','ahorro','textos'=>[]], ...]
 */
function zp_agrupar($listas)
{
    $grupos = [];
    $por_ml = [];
    foreach ($listas as $prov => $items) {
        foreach ($items as $it) {
            $f = zp_normalizar($it['texto']);
            $clave = $f['ml'] ?: 0;
            $cands = $por_ml[$clave] ?? [];
            if ($f['ml']) {
                $cands = array_merge($cands, $por_ml[0] ?? []);
            }
            $destino = null;
            foreach ($cands as $gi) {
                if (zp_mismo($f, $grupos[$gi]['ficha'])) {
                    $destino = $gi;
                    break;
                }
            }
            if ($destino === null) {
                $grupos[] = ['ficha' => $f, 'items' => []];
                $destino = count($grupos) - 1;
                $por_ml[$clave][] = $destino;
            }
            $grupos[$destino]['items'][] = [$prov, $it];
        }
    }
    $out = [];
    foreach ($grupos as $g) {
        $precios = [];
        $textos = [];
        $nombre = null;
        foreach ($g['items'] as [$prov, $it]) {
            if (!isset($precios[$prov]) || $it['precio'] < $precios[$prov]) {
                $precios[$prov] = $it['precio'];
            }
            $textos[$prov . ': ' . $it['texto']] = 1;
            if ($nombre === null || strlen($it['texto']) < strlen($nombre)) {
                $nombre = $it['texto'];
            }
        }
        $mejor = min($precios);
        $prov_mejor = array_search($mejor, $precios, true);
        $out[] = [
            'ficha' => $g['ficha'],
            'nombre' => $nombre,
            'ml' => $g['ficha']['ml'],
            'precios' => $precios,
            'mejor' => $mejor,
            'proveedor' => $prov_mejor,
            'ahorro' => max($precios) - $mejor,
            'textos' => array_keys($textos),
        ];
    }
    usort($out, function ($a, $b) {
        $c = count($b['precios']) - count($a['precios']);
        return $c ?: strcasecmp($a['nombre'], $b['nombre']);
    });
    return $out;
}

/** Lo que el panel ignora en las listas: licores, Ilmin y las palabras que agreguen en Ajustes. */
function zp_re_licor()
{
    static $re = null;
    if ($re === null) {
        $base = 'licor|licores|whisky|whiskey|vodka|ron|tequila|ginebra|gin|champagne|champana|vino|cerveza|baileys|jagermeister|cognac|aguardiente|amaretto|mezcal|brandy|espumoso|sake|buchanan|buchanans|smirnoff|hennessy|gordons|coronita|budweiser|stella artois|ilmin';
        foreach (preg_split('/[\r\n,]+/', (string) get_option('zp_ignorar', '')) as $w) {
            $w = trim(strtolower(remove_accents($w)));
            if ($w !== '') {
                $base .= '|' . preg_quote($w, '/');
            }
        }
        $re = '/\b(' . $base . ')\b/i';
    }
    return $re;
}

/** ¿El texto es de un licor? (los licores no se manejan en el panel) */
function zp_texto_licor($texto)
{
    return (bool) preg_match(zp_re_licor(), remove_accents((string) $texto));
}

/** Quita los licores de una lista de renglones [['texto', ...], ...]. */
function zp_sin_licores($items)
{
    return array_values(array_filter($items, function ($it) {
        return !zp_texto_licor($it['texto']);
    }));
}

/** Clave fija de un producto (para recordar alertas ignoradas). */
function zp_clave_ficha($f)
{
    return md5(implode('|', [$f['marca'], $f['nucleo'], $f['ml'], $f['conc'], $f['genero'], $f['tester'] ? 't' : '', $f['variantes']]));
}

/**
 * Cuadro del pedido: para cada producto que necesitamos, el precio de cada proveedor.
 * $pedido: [['texto','cantidad']]  ·  $grupos: salida de zp_agrupar()
 * Si el pedido no dice el tamaño, se muestran todos los tamaños que se encuentren.
 */
function zp_cuadro_pedido($pedido, $grupos, $proveedores)
{
    $filas = [];
    foreach ($pedido as $p) {
        $f = zp_normalizar($p['texto']);
        $hallados = [];
        foreach ($grupos as $g) {
            if (zp_mismo($f, $g['ficha'])) {
                $hallados[] = $g;
            }
        }
        if (!$hallados) {
            $filas[] = ['pedido' => $p['texto'], 'cantidad' => $p['cantidad'], 'ml' => $f['ml'], 'precios' => [],
                        'mejor' => null, 'proveedor' => null, 'ahorro' => 0, 'textos' => []];
            continue;
        }
        usort($hallados, function ($a, $b) {
            return ($a['ml'] ?: 0) - ($b['ml'] ?: 0);
        });
        foreach ($hallados as $g) {
            $filas[] = [
                'pedido' => $p['texto'],
                'cantidad' => $p['cantidad'],
                'ml' => $g['ml'],
                'precios' => $g['precios'],
                'mejor' => $g['mejor'],
                'proveedor' => $g['proveedor'],
                'ahorro' => $g['ahorro'],
                'textos' => $g['textos'],
            ];
        }
    }
    return $filas;
}
