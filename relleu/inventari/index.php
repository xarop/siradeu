<?php
/**
 * Inventari Sira10 · Gestió d'inventari per al traspàs del local
 * Inspirat en el look and feel de relleu/index.html (Sira10 · C/ Verdi, 85)
 * Idioma: català · Servidor: PHP
 */

define('INVENTARI_DIR', __DIR__);
define('FOTOS_DIR', INVENTARI_DIR . '/fotos');
define('DATA_DIR', INVENTARI_DIR . '/data');
define('DATA_FILE', DATA_DIR . '/inventari.json');
define('UPLOADS_DIR', INVENTARI_DIR . '/fotos/uploads');

if (!is_dir(DATA_DIR)) {    mkdir(DATA_DIR, 0755, true);
}
if (!is_dir(FOTOS_DIR)) {   mkdir(FOTOS_DIR, 0755, true);
}
if (!is_dir(UPLOADS_DIR)) { mkdir(UPLOADS_DIR, 0755, true);
}

function carregarInventari()
{
    if (!file_exists(DATA_FILE)) { return [];
    }
    $data = json_decode(file_get_contents(DATA_FILE), true);
    return is_array($data) ? $data : [];
}
function desarInventari(array $items)
{
    return file_put_contents(DATA_FILE, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false;
}
function generarId(array $items)
{
    $max = 0;
    foreach ($items as $item) {
        if (isset($item['id']) && is_numeric($item['id'])) { $max = max($max, (int)$item['id']);
        }
    }
    return $max + 1;
}

$CATEGORIES = [
    'mobles'    => 'Mobles',
    'electro'   => 'Electrodomèstics',
    'tecnologia'=> 'Tecnologia i informàtica',
    'audio'     => 'Àudio',
    'maquinaria'=> 'Maquinària i eines',
    'seguretat' => 'Seguretat i domòtica',
    'cuina'     => 'Cuina i office',
    'iluminacio'=> 'Il·luminació',
    'textil'    => 'Tèxtil',
    'oficina'   => 'Oficina i impressió',
    'vaixella'  => 'Vaixella i parament',
    'emmagatzematge' => 'Emmagatzematge',
    'accessoris'=> 'Accessoris i ferratges',
    'decoracio' => 'Decoració',
    'jardin'    => 'Jardí i exterior',
    'divers'    => 'Divers',
];
$ESTATS = [
    'disponible'  => 'Disponible',
    'nodisponible'=> 'No disponible',
    'venut'       => 'Venut',
];

$message = '';
$messageType = 'info';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'afegir') {
        $items = carregarInventari();
        $nom    = trim($_POST['nom'] ?? '');
        $categoria = $_POST['categoria'] ?? 'divers';
        $descripcio = trim($_POST['descripcio'] ?? '');
        $preu_original = (float)($_POST['preu_original'] ?? 0);
        $estat     = $_POST['estat'] ?? 'disponible';
        $condicio  = $_POST['condicio'] ?? 'bo';
        $observacions = trim($_POST['observacions'] ?? '');
        if ($nom === '') {
            $message = 'El nom de l\'ítem és obligatori.';
            $messageType = 'error';
        } else {
            $foto = '';
            if (!empty($_FILES['foto']['tmp_name'])) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                if (in_array($ext, $allowed)) {
                    $nomFitxer = uniqid('inv_', true) . '.' . $ext;
                    $destin = UPLOADS_DIR . '/' . $nomFitxer;
                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $destin)) {
                        $foto = 'fotos/uploads/' . $nomFitxer;
                    } else {
                        $message = 'No s\'ha pogut desar la foto pujada.';
                        $messageType = 'error';
                    }
                } else {
                    $message = 'Format de foto no permès. Utilitza JPG, PNG, WEBP o GIF.';
                    $messageType = 'error';
                }
            }
            if ($messageType !== 'error') {
                $preu_suggerit = calcularPreuSegonaMa($preu_original, $condicio);
                $items[] = [
                    'id'            => generarId($items),
                    'nom'           => $nom,
                    'categoria'     => $categoria,
                    'descripcio'    => $descripcio,
                    'foto'          => $foto,
                    'fotos'         => $foto !== '' ? [$foto] : [],
                    'preu_original' => $preu_original,
                    'preu_suggerit' => $preu_suggerit,
                    'estat'         => $estat,
                    'condicio'      => $condicio,
                    'observacions'  => $observacions,
                    'data_afegit'   => date('Y-m-d H:i:s'),
                ];
                $message = desarInventari($items) ? 'Ítem afegit correctament.' : 'Error al desar l\'ítem.';
                $messageType = $message === 'Error al desar l\'ítem.' ? 'error' : 'success';
            }
        }
    }

    elseif ($action === 'editar') {
        $items = carregarInventari();
        $id = (int)($_POST['id'] ?? 0);
        $index = null;
        foreach ($items as $i => $item) { if ((int)$item['id'] === $id) { $index = $i; break;
        }
        }
        if ($index === null) {
            $message = 'Ítem no trobat.';
            $messageType = 'error';
        } else {
            $nom    = trim($_POST['nom'] ?? '');
            $categoria = $_POST['categoria'] ?? 'divers';
            $descripcio = trim($_POST['descripcio'] ?? '');
            $preu_original = (float)($_POST['preu_original'] ?? 0);
            $estat     = $_POST['estat'] ?? 'disponible';
            $condicio  = $_POST['condicio'] ?? 'bo';
            $observacions = trim($_POST['observacions'] ?? '');
            if ($nom === '') {
                $message = 'El nom de l\'ítem és obligatori.';
                $messageType = 'error';
            } else {
                $foto = $items[$index]['foto'];
                $fotos = $items[$index]['fotos'] ?? [];
                if (!is_array($fotos)) { $fotos = [];
                }
                if (!empty($foto) && !in_array($foto, $fotos, true)) { array_unshift($fotos, $foto);
                }
                if (!empty($_FILES['foto']['tmp_name'])) {
                    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                    if (in_array($ext, $allowed)) {
                        $nomFitxer = uniqid('inv_', true) . '.' . $ext;
                        $destin = UPLOADS_DIR . '/' . $nomFitxer;
                        if (move_uploaded_file($_FILES['foto']['tmp_name'], $destin)) {
                            $foto = 'fotos/uploads/' . $nomFitxer;
                            $fotos[] = $foto;
                        }
                    }
                }
                $preu_suggerit = calcularPreuSegonaMa($preu_original, $condicio);
                $items[$index] = array_merge(
                    $items[$index], [
                    'nom'           => $nom,
                    'categoria'     => $categoria,
                    'descripcio'    => $descripcio,
                    'foto'          => $foto,
                    'fotos'         => array_values(array_unique($fotos)),
                    'preu_original' => $preu_original,
                    'preu_suggerit' => $preu_suggerit,
                    'estat'         => $estat,
                    'condicio'      => $condicio,
                    'observacions'  => $observacions,
                    'data_modificacio' => date('Y-m-d H:i:s'),
                    ]
                );
                $message = desarInventari($items) ? 'Ítem actualitzat correctament.' : 'Error al actualitzar l\'ítem.';
                $messageType = $message === 'Error al actualitzar l\'ítem.' ? 'error' : 'success';
            }
        }
    }

    elseif ($action === 'canvia_estat') {
        $items = carregarInventari();
        $id = (int)($_POST['id'] ?? 0);
        $nouEstat = $_POST['estat'] ?? 'disponible';
        $canviat = false;
        foreach ($items as &$item) {
            if ((int)$item['id'] === $id) { $item['estat'] = $nouEstat; $canviat = true; break;
            }
        }
        unset($item);
        if ($canviat && desarInventari($items)) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['ok' => true, 'estat' => $nouEstat]);
                exit;
            }
            $message = 'Estat actualitzat.';
            $messageType = 'success';
        } else {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode(['ok' => false]);
                exit;
            }
            $message = 'Error al actualitzar l\'estat.';
            $messageType = 'error';
        }
    }

    elseif ($action === 'canvia_estat_rapid') {
        $items = carregarInventari();
        $id = (int)($_POST['id'] ?? 0);
        foreach ($items as &$item) {
            if ((int)$item['id'] === $id) {
                $item['estat'] = ($item['estat'] === 'disponible') ? 'nodisponible' : 'disponible';
                break;
            }
        }
        unset($item);
        desarInventari($items);
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }
}

$items = carregarInventari();

// ============================================================================
// Les fotos noves a l'arrel de fotos/ s'importen com a pendents d'identificar.
// ============================================================================
function importaFotos(array $items): array
{
    $fotosDir = FOTOS_DIR;
    $exts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $nomsExistents = [];
    foreach ($items as $item) {
        $fotosExistents = $item['fotos'] ?? [];
        if (!is_array($fotosExistents)) { $fotosExistents = [];
        }
        if (!empty($item['foto'])) { $fotosExistents[] = $item['foto'];
        }
        foreach ($fotosExistents as $fotoExistent) {
            if (is_string($fotoExistent)) { $nomsExistents[] = basename($fotoExistent);
            }
        }
    }

    if (!is_dir($fotosDir)) {
        return $items;
    }

    $fitxers = scandir($fotosDir);
    foreach ($fitxers as $fitxer) {
        if (in_array($fitxer, ['.', '..'])) { continue;
        }
        $rutaCompleta = $fotosDir . '/' . $fitxer;
        if (!is_file($rutaCompleta)) { continue;
        }
        $ext = strtolower(pathinfo($fitxer, PATHINFO_EXTENSION));
        if (!in_array($ext, $exts)) { continue;
        }
        if (in_array($fitxer, $nomsExistents)) { continue;
        }

        $contingut = contingutPerRevisar($fitxer);

        $items[] = [
            'id'            => generarId($items),
            'nom'           => $contingut['nom'],
            'categoria'     => $contingut['categoria'],
            'descripcio'    => $contingut['descripcio'],
            'foto'          => 'fotos/' . $fitxer,
            'preu_original' => $contingut['preu_original'],
            'preu_suggerit' => $contingut['preu_suggerit'],
            'estat'         => 'disponible',
            'condicio'      => $contingut['condicio'],
            'observacions'  => 'Importat automàticament des de ' . $fitxer,
            'data_afegit'   => date('Y-m-d H:i:s'),
        ];
        $nomsExistents[] = $fitxer;
    }

    return $items;
}

function contingutPerRevisar(string $nomFitxer): array
{
    return [
        'nom'            => 'Article per identificar',
        'categoria'      => 'divers',
        'descripcio'     => 'Foto importada (' . $nomFitxer . '). Identifica l’article i revisa’n l’estat abans de valorar-lo.',
        'preu_original'  => 0,
        'preu_suggerit'  => 0,
        'condicio'       => 'acceptable',
    ];
}

$items = importaFotos($items);
desarInventari($items); // Desa els nous ítems importats

usort(
    $items, function ($a, $b) {
        return strtotime($b['data_afegit'] ?? '1970-01-01') - strtotime($a['data_afegit'] ?? '1970-01-01');
    }
);

$f_categoria = $_GET['categoria'] ?? '';
$f_estat     = $_GET['estat'] ?? '';
$f_cerca     = trim($_GET['cerca'] ?? '');

$itemsFiltrats = [];
foreach ($items as $item) {
    if ($f_categoria !== '' && $item['categoria'] !== $f_categoria) { continue;
    }
    if ($f_estat !== '' && $item['estat'] !== $f_estat) { continue;
    }
    if ($f_cerca !== '') {
        $agulla = mb_strtolower($f_cerca, 'UTF-8');
        if (mb_stripos($item['nom'] ?? '', $agulla, 0, 'UTF-8') === false
            && mb_stripos($item['descripcio'] ?? '', $agulla, 0, 'UTF-8') === false
        ) {
            continue;
        }
    }
    $itemsFiltrats[] = $item;
}

function calcularPreuSegonaMa(float $preuOriginal, string $condicio): float
{
    if ($preuOriginal <= 0) { return 0;
    }
    $factors = ['excel·lent' => 0.70, 'bo' => 0.50, 'acceptable' => 0.30, 'deteriorat' => 0.15];
    return round($preuOriginal * ($factors[$condicio] ?? 0.50), 2);
}

$valorTotalDisponible = 0;
$valorTotalNoDisponible = 0;
$valorTotalGeneral    = 0;
foreach ($itemsFiltrats as $item) {
    if ($item['estat'] === 'disponible') {
        $valorTotalDisponible += $item['preu_suggerit'] ?? 0;
        $valorTotalGeneral += $item['preu_suggerit'] ?? 0;
    } elseif ($item['estat'] === 'nodisponible') {
        $valorTotalNoDisponible += $item['preu_suggerit'] ?? 0;
    }
}

$totalItems = count($itemsFiltrats);
$totalDisponibles = count(array_filter($itemsFiltrats, fn($i) => $i['estat'] === 'disponible'));
$totalNoDisponibles = count(array_filter($itemsFiltrats, fn($i) => $i['estat'] === 'nodisponible'));

$itemEditar = null;
if (isset($_GET['editar'])) {
    $idEditar = (int)$_GET['editar'];
    foreach ($items as $item) {
        if ((int)$item['id'] === $idEditar) { $itemEditar = $item; break;
        }
    }
}

function htmlE($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="ca">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventari Sira10 · Gestió de traspàs · C/ Verdi, 85</title>
    <meta name="description" content="Inventari de béns del local Sira10 per calcular el traspàs. Marca disponible/no disponible, calcula preus de segona mà i exporta el dossier.">
    <link rel="shortcut icon" href="../../assets/images/favicon.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
</head>
<body class="inventory-page">
    <?php if (!empty($message)) : ?>
    <div class="inv-message inv-message--<?php echo htmlE($messageType) ?>" role="alert">
        <?php echo htmlE($message) ?>
    </div>
    <?php endif; ?>

    <header class="site-header">
        <div class="container nav-inner">
            <a class="brand" href="../index.html#inici" aria-label="Sira10 Relleu, inici">
                <img src="../../assets/images/logo-2.svg" alt="Logotip de Sira10" width="34" height="34">
                <span class="brand-wordmark">Sira<sup>10</sup> <span class="brand-tag">Relleu</span></span>
            </a>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-menu"
                    aria-label="Obre el menú de navegació">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M3 5h14M3 10h14M3 15h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                </svg>
            </button>
            <nav id="nav-menu" class="nav-links" aria-label="Navegació principal">
                <a href="../index.html#inici">Inici</a>
                <a href="../index.html#historia">Història</a>
                <a href="../index.html#presencia">Presència</a>
                <a href="../index.html#comunitat">Comunitat</a>
                <a href="../index.html#valors">Valors</a>
                <a href="../index.html#espais">Espais</a>
                <a href="../index.html#pati">Pati</a>
                <a href="../index.html#condicions">Condicions</a>
                <a href="../index.html#galeria">Fotos</a>
                <a href="../calculadora/">Calculadora</a>
                <a href="./" aria-current="page">Inventari</a>
                <a href="../index.html#contacte">Contacte</a>
                <a class="nav-cta" href="../index.html#contacte">Concertar visita</a>
            </nav>
            <a class="nav-cta" href="../index.html#contacte">Concertar Visita</a>
        </div>
    </header>

    <div class="container print-only inventory-print-header">
        <div class="print-dossier-brand">
            <img src="../../assets/images/logo-2.svg" alt="" width="28" height="28">
            <div>
                <strong>Sira10 · Inventari del dossier de relleu</strong>
                <span>Carrer de Verdi, 85 · Vila de Gràcia, Barcelona</span>
            </div>
        </div>
    </div>

    <main class="inv-main">
    <section class="hero inv-hero">
        <span class="eyebrow">Inventari de projecte · Relleu Sira10</span>
        <h1 class="hero-title">L'equipament de Sira10 <span>per preparar el traspàs</span></h1>
        <p class="hero-lead">Consulta i actualitza els articles, marca què s'inclou en el traspàs i afegeix els elements que falten. Les estimacions són orientatives.</p>
        <div class="btn-group inv-hero-actions">
            <a href="#afegir" class="btn btn--primary no-print">Afegir nou ítem</a>
            <a href="#inventari" class="btn btn--outline no-print">Veure inventari i filtres</a>
            <button id="print-inventory-button" class="btn btn--ghost no-print inv-print-button" type="button">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                Imprimir inventari (PDF)
            </button>
        </div>
    </section>

    <section class="inv-summary">
        <div class="inv-summary-card inv-summary-card--total">
            <span class="label">Total inclòs al traspàs</span>
            <span class="value" id="resumValorTraspas"><?php echo number_format($valorTotalGeneral, 0, ',', '.') ?> €</span>
        </div>
        <div class="inv-summary-card inv-summary-card--disp">
            <span class="label">Articles disponibles</span>
            <span class="value" id="resumDisponibles"><?php echo $totalDisponibles ?></span>
        </div>
        <div class="inv-summary-card inv-summary-card--nodisp">
            <span class="label">No disponibles (<span id="resumNoDisponibles"><?php echo $totalNoDisponibles ?></span>)</span>
            <span class="value" id="resumValorExclos"><?php echo number_format($valorTotalNoDisponible, 0, ',', '.') ?> €</span>
        </div>
        <div class="inv-summary-card">
            <span class="label">Total ítems</span>
            <span class="value" id="resumTotalItems"><?php echo $totalItems ?></span>
        </div>
    </section>

    <section class="no-print">
        <details class="inv-form-details" <?php echo $itemEditar ? 'open' : '' ?>>
            <summary id="afegir">
            <?php if ($itemEditar) : ?>
            Editar ítem #<?php echo (int)$itemEditar['id'] ?>
            <?php else: ?>
            Afegir nou ítem a l'inventari
            <?php endif; ?>
            </summary>
            <div class="inv-form-card">
            <?php if ($itemEditar) : ?>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="editar">
                <input type="hidden" name="id" value="<?php echo (int)$itemEditar['id'] ?>">
                <?php
                $catSel    = $itemEditar['categoria'] ?? 'divers';
                $estatSel  = $itemEditar['estat'] ?? 'disponible';
                $condSel   = $itemEditar['condicio'] ?? 'bo';
                $po        = (float)($itemEditar['preu_original'] ?? 0);
                $ps        = (float)($itemEditar['preu_suggerit'] ?? 0);
                ?>
            <?php else: ?>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="afegir">
                <?php
                $catSel    = 'divers';
                $estatSel  = 'disponible';
                $condSel   = 'bo';
                $po        = 0;
                $ps        = 0;
                ?>
            <?php endif; ?>

            <div class="inv-form-grid">
                <div class="inv-field">
                    <label for="nom">Nom de l'ítem <span class="inv-required">*</span></label>
                    <input type="text" id="nom" name="nom" required
                           value="<?php echo htmlE($itemEditar['nom'] ?? '') ?>">
                </div>
                <div class="inv-field">
                    <label for="categoria">Categoria</label>
                    <select id="categoria" name="categoria">
                        <?php foreach ($CATEGORIES as $key => $nom): ?>
                        <option value="<?php echo htmlE($key) ?>" <?php echo $catSel === $key ? 'selected' : '' ?>>
                            <?php echo htmlE($nom) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="inv-field">
                    <label for="estat">Estat</label>
                    <select id="estat" name="estat">
                        <?php foreach ($ESTATS as $key => $nom): ?>
                        <option value="<?php echo htmlE($key) ?>" <?php echo $estatSel === $key ? 'selected' : '' ?>>
                            <?php echo htmlE($nom) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="inv-field">
                    <label for="condicio">Estat de conservació</label>
                    <select id="condicio" name="condicio">
                        <option value="excel·lent" <?php echo $condSel === 'excel·lent' ? 'selected' : '' ?>>Excel·lent (≈70% preu original)</option>
                        <option value="bo"         <?php echo $condSel === 'bo'         ? 'selected' : '' ?>>Bo (≈50% preu original)</option>
                        <option value="acceptable" <?php echo $condSel === 'acceptable' ? 'selected' : '' ?>>Acceptable (≈30% preu original)</option>
                        <option value="deteriorat" <?php echo $condSel === 'deteriorat' ? 'selected' : '' ?>>Deteriorat (≈15% preu original)</option>
                    </select>
                </div>
                <div class="inv-field">
                    <label for="preu_original">Valor nou equivalent aprox. (€)</label>
                    <input type="number" id="preu_original" name="preu_original" min="0" step="0.01"
                           value="<?php echo $po ?>" placeholder="0.00">
                    <span class="inv-field-help">Base orientativa per calcular el valor de segona mà; no és una factura de compra.</span>
                </div>
                <div class="inv-field">
                    <label for="preu_suggerit">Preu sugg. segona mà (€)</label>
                    <input type="number" id="preu_suggerit" name="preu_suggerit" min="0" step="0.01"
                           value="<?php echo $ps ?>" readonly>
                    <span class="inv-field-help">Calculat automàticament segons l'estat de conservació.</span>
                </div>
                <div class="inv-field inv-field-full">
                    <label for="descripcio">Descripció</label>
                    <textarea id="descripcio" name="descripcio" rows="2" placeholder="Detalls, marca, model, anys d'ús…"><?php echo htmlE($itemEditar['descripcio'] ?? '') ?></textarea>
                </div>
                <div class="inv-field inv-field-full">
                    <label for="foto">Foto de l'ítem</label>
                    <input type="file" id="foto" name="foto" accept="image/*" capture="environment">
                    <span class="inv-field-help">JPG, PNG, WEBP o GIF. Mida recomanada màxima: 5 MB.</span>
                    <div id="fotoPreview" class="foto-preview inv-photo-preview">
                        <img id="fotoPreviewImg" src="" alt="Previsualització">
                        <p class="foto-preview-caption" id="fotoPreviewCaption"></p>
                    </div>
                </div>
                <div class="inv-field inv-field-full">
                    <label for="observacions">Observacions</label>
                    <textarea id="observacions" name="observacions" rows="2" placeholder="Observacions per al traspàs…"><?php echo htmlE($itemEditar['observacions'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="inv-form-actions">
                <button type="submit" class="inv-btn inv-btn--primary">
                    <?php echo $itemEditar ? 'Guardar canvis' : 'Afegir ítem' ?>
                </button>
                <?php if ($itemEditar) : ?>
                <a href="index.php" class="inv-btn inv-btn--view">Cancel·lar</a>
                <?php endif; ?>
            </div>
            </form>
            </div>
        </details>
    </section>
    <section id="inventari" class="inv-filters no-print">
        <form method="get" action="#inventari" class="inv-filter-form">
            <label for="cerca" class="sr-only">Cerca</label>
            <input type="search" id="cerca" name="cerca" placeholder="Cerca per nom o descripció…"
                   value="<?php echo htmlE($f_cerca) ?>">
            <label for="filtre-categoria" class="sr-only">Categoria</label>
            <select id="filtre-categoria" name="categoria">
                <option value="">Totes les categories</option>
                <?php foreach ($CATEGORIES as $key => $nom): ?>
                <option value="<?php echo htmlE($key) ?>" <?php echo $f_categoria === $key ? 'selected' : '' ?>>
                    <?php echo htmlE($nom) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <label for="filtre-estat" class="sr-only">Estat</label>
            <select id="filtre-estat" name="estat">
                <option value="">Tots els estats</option>
                <?php foreach ($ESTATS as $key => $nom): ?>
                <option value="<?php echo htmlE($key) ?>" <?php echo $f_estat === $key ? 'selected' : '' ?>>
                    <?php echo htmlE($nom) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn--outline inv-filter-submit">Filtrar</button>
        </form>
        <?php if ($f_cerca !== '' || $f_categoria !== '' || $f_estat !== '') : ?>
        <a href="index.php" class="inv-btn-clear">Neteja filtres</a>
        <?php endif; ?>
    </section>
    <p class="inv-intro-note">Les valoracions són orientatives i basades en les fotos; cal confirmar marca, model, funcionament, quantitat i estat. Només els articles disponibles compten al total del traspàs; els no disponibles es mantenen a l'inventari, però queden fora del total fins que les parts acordin incloure'ls.</p>
    <section>
        <?php if ($totalItems === 0) : ?>
        <div class="inv-empty">
            <h2>Encara no hi ha ítems a l'inventari</h2>
            <p>Afegeix el primer ítem utilitzant el formulari de dalt.</p>
            <a href="#afegir" class="btn btn--primary no-print">Afegir primer ítem</a>
        </div>
        <?php else: ?>
        <div class="inv-grid" id="invGrid">
            <?php foreach ($itemsFiltrats as $item): ?>
                <?php
                $id      = (int)($item['id'] ?? 0);
                $nom     = htmlE($item['nom'] ?? 'Sense nom');
                $catKey  = $item['categoria'] ?? 'divers';
                $catNom  = $CATEGORIES[$catKey] ?? 'Divers';
                $estat   = $item['estat'] ?? 'disponible';
                $estatNom= $ESTATS[$estat] ?? 'Desconegut';
                $desc    = htmlE($item['descripcio'] ?? '');
                $po      = (float)($item['preu_original'] ?? 0);
                $ps      = (float)($item['preu_suggerit'] ?? 0);
                $fotoRel = $item['foto'] ?? '';
                $fotosRel = $item['fotos'] ?? [];
                if (!is_array($fotosRel)) { $fotosRel = [];
                }
                if (!empty($fotoRel)) { array_unshift($fotosRel, $fotoRel);
                }
                $fotosRel = array_values(array_unique(array_filter($fotosRel, 'is_string')));
                $fotosDisponibles = array_values(
                    array_filter(
                        $fotosRel, function ($ruta) {
                            return file_exists(__DIR__ . '/' . $ruta);
                        }
                    )
                );
                $fotoAbs = $fotosDisponibles[0] ?? '';
                ?>
            <article class="inv-card" data-id="<?php echo $id ?>" data-estat="<?php echo $estat ?>" data-preu="<?php echo $ps ?>">
                <div class="inv-card-media <?php echo count($fotosDisponibles) > 1 ? 'has-multiple' : '' ?>">
                    <?php if ($fotoAbs) : ?>
                        <?php foreach ($fotosDisponibles as $fotoIndex => $foto): ?>
                    <button type="button" class="inv-card-image"
                            data-lightbox-src="<?php echo htmlE($foto) ?>"
                            data-lightbox-caption="<?php echo $nom ?> · foto <?php echo $fotoIndex + 1 ?>"
                            aria-label="Ampliar foto de <?php echo $nom ?> · foto <?php echo $fotoIndex + 1 ?>">
                        <img src="<?php echo htmlE($foto) ?>" alt="<?php echo $nom ?> · foto <?php echo $fotoIndex + 1 ?>"
                             loading="lazy"
                             onerror="const media=this.closest('.inv-card-media'); this.closest('.inv-card-image').remove(); if (!media.querySelector('.inv-card-image')) media.classList.add('is-missing');">
                    </button>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <div class="no-foto">Sense foto</div>
                    <?php endif; ?>
                    <button type="button" class="inv-card-status inv-card-status--<?php echo $estat ?>"
                            data-item-id="<?php echo $id ?>" data-estat="<?php echo $estat ?>"
                            title="Marca com a <?php echo $estat === 'disponible' ? 'no disponible' : 'disponible' ?>"
                            aria-label="Marca com a <?php echo $estat === 'disponible' ? 'no disponible' : 'disponible' ?>">
                        <?php echo htmlE($estatNom) ?>
                    </button>
                    <a href="index.php?editar=<?php echo $id ?>" class="inv-card-edit"
                       title="Editar <?php echo $nom ?>" aria-label="Editar <?php echo $nom ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg>
                    </a>
                </div>
                <div class="inv-card-body">
                    <div class="inv-card-meta">
                        <span class="inv-card-cat"><?php echo htmlE($catNom) ?></span>
                        <?php if ($ps > 0) : ?>
                        <span class="inv-card-preu"><?php echo number_format($ps, 0, ',', '.') ?> €</span>
                        <?php else: ?>
                        <span class="inv-card-preu inv-card-preu--zero">Sense preu</span>
                        <?php endif; ?>
                    </div>
                    <h3><?php echo $nom ?></h3>
                    <?php if ($desc !== '') : ?>
                    <p><?php echo $desc ?></p>
                    <?php endif; ?>
                    <?php if ($po > 0) : ?>
                    <div class="inv-price-comparison">
                        <span>Valor nou equivalent aprox.: <del><?php echo number_format($po, 0, ',', '.') ?> €</del></span>
                        <span class="inv-price-used">Segona mà: <?php echo number_format($ps, 0, ',', '.') ?> €</span>
                    </div>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <section class="inventory-print-contact print-only">
        <div>
            <h2>Contacte i inventari en línia</h2>
            <p>Per a visites i consultes: siradeu@gmail.com · +34 622 664 278</p>
            <p>Carrer de Verdi, 85 · 08012 Vila de Gràcia, Barcelona</p>
            <strong>siradeu.com/relleu/inventari</strong>
        </div>
        <img src="../qr-inventari.png" alt="Codi QR per obrir l'inventari en línia" width="72" height="72">
    </section>
    </main>
    <div class="inv-lightbox" id="invLightbox" role="dialog" aria-modal="true" aria-labelledby="invLightboxCaption">
        <button class="inv-lightbox-close" id="invLightboxClose" aria-label="Tanca la imatge ampliada">×</button>
        <div class="inv-lightbox-dialog">
            <img id="invLightboxImg" src="" alt="">
            <p id="invLightboxCaption" class="inv-lightbox-caption"></p>
        </div>
    </div>

    <footer class="site-footer no-print">
        <div class="container footer-inner">
            <div class="footer-brand">
                <img src="../../assets/images/logo.svg" alt="" width="30" height="30" aria-hidden="true">
                <span>Sira10 · Relleu al barri</span>
            </div>
            <div class="footer-meta">
                Carrer de Verdi, 85 · Vila de Gràcia, Barcelona ·
                <a href="https://siradeu.com/">siradeu.com</a> ·
                <a href="https://siradeu.com/fotos/">Galeria de fotos</a> ·
                Desenvolupat per <a href="https://xarop.com/">xarop.com</a>
            </div>
        </div>
    </footer>

    <script>
        const navToggle = document.querySelector('.nav-toggle');
        const navMenu = document.getElementById('nav-menu');
        if (navToggle && navMenu) {
            navToggle.addEventListener('click', function () {
                const isOpen = navMenu.classList.toggle('is-open');
                navToggle.setAttribute('aria-expanded', String(isOpen));
            });
            navMenu.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    navMenu.classList.remove('is-open');
                    navToggle.setAttribute('aria-expanded', 'false');
                });
            });
        }

        const printInventoryButton = document.getElementById('print-inventory-button');
        if (printInventoryButton) {
            printInventoryButton.addEventListener('click', function () {
                window.print();
            });
        }

        const inventoryFilterForm = document.querySelector('.inv-filter-form');
        if (inventoryFilterForm) {
            inventoryFilterForm.querySelectorAll('select').forEach(function (filter) {
                filter.addEventListener('change', function () {
                    inventoryFilterForm.requestSubmit();
                });
            });
        }

        async function canviaEstatRapid(id, estatActual) {
            const nouEstat = estatActual === 'disponible' ? 'nodisponible' : 'disponible';
            try {
                const resp = await fetch('index.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: 'action=canvia_estat_rapid&id=' + id
                });
                if (resp.ok) {
                    const card = document.querySelector('.inv-card[data-id="' + id + '"]');
                    if (card) {
                        const statusButton = card.querySelector('.inv-card-status');
                        card.dataset.estat = nouEstat;
                        if (statusButton) {
                            const nextState = nouEstat === 'disponible' ? 'no disponible' : 'disponible';
                            statusButton.dataset.estat = nouEstat;
                            statusButton.className = 'inv-card-status inv-card-status--' + nouEstat;
                            statusButton.textContent = nouEstat === 'disponible' ? 'Disponible' : 'No disponible';
                            statusButton.setAttribute('aria-label', 'Marca com a ' + nextState);
                            statusButton.title = 'Marca com a ' + nextState;
                        }
                        actualitzaResumInventari();
                    }
                }

            } catch (e) {
                console.error(e);
            }
        }

        function actualitzaResumInventari() {
            const cards = Array.from(document.querySelectorAll('.inv-card'));
            const disponibles = cards.filter(card => card.dataset.estat === 'disponible');
            const noDisponibles = cards.filter(card => card.dataset.estat === 'nodisponible');
            const suma = llista => llista.reduce((total, card) => total + (parseFloat(card.dataset.preu) || 0), 0);
            const euros = valor => new Intl.NumberFormat('ca-ES', { maximumFractionDigits: 0 }).format(valor) + ' €';

            const total = document.getElementById('resumValorTraspas');
            const countDisponibles = document.getElementById('resumDisponibles');
            const countNoDisponibles = document.getElementById('resumNoDisponibles');
            const valorExclos = document.getElementById('resumValorExclos');
            const totalItems = document.getElementById('resumTotalItems');
            if (total) total.textContent = euros(suma(disponibles));
            if (countDisponibles) countDisponibles.textContent = disponibles.length;
            if (countNoDisponibles) countNoDisponibles.textContent = noDisponibles.length;
            if (valorExclos) valorExclos.textContent = euros(suma(noDisponibles));
            if (totalItems) totalItems.textContent = cards.length;
        }

        const lightbox   = document.getElementById('invLightbox');
        const lightboxImg= document.getElementById('invLightboxImg');
        const lightboxCap= document.getElementById('invLightboxCaption');
        const closeBtn   = document.getElementById('invLightboxClose');

        function openLightbox(src, caption) {
            if (!lightbox || !lightboxImg) return;
            if (!src) return;
            lightboxImg.src = src;
            lightboxImg.alt = caption || '';
            if (lightboxCap) lightboxCap.textContent = caption || '';
            lightbox.classList.add('is-open');
            document.body.style.overflow = 'hidden';
            if (closeBtn) closeBtn.focus();
        }

        document.querySelectorAll('.inv-card-image').forEach(function (photoButton) {
            photoButton.addEventListener('click', function () {
                openLightbox(photoButton.dataset.lightboxSrc, photoButton.dataset.lightboxCaption);
            });
        });

        document.querySelectorAll('.inv-card-status').forEach(function (statusButton) {
            statusButton.addEventListener('click', function () {
                canviaEstatRapid(Number(statusButton.dataset.itemId), statusButton.dataset.estat);
            });
        });

        function closeLightbox() {
            if (!lightbox) return;
            lightbox.classList.remove('is-open');
            lightboxImg.src = '';
            document.body.style.overflow = '';
        }

        if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
        if (lightbox) {
            lightbox.addEventListener('click', function (e) {
                if (e.target === lightbox) closeLightbox();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && lightbox && lightbox.classList.contains('is-open')) closeLightbox();
        });

        const preuOrigInput = document.getElementById('preu_original');
        const condicioSelect= document.getElementById('condicio');
        const preuSugInput  = document.getElementById('preu_suggerit');

        function actualitzaPreuSuggerit() {
            if (!preuOrigInput || !condicioSelect || !preuSugInput) return;
            const original = parseFloat(preuOrigInput.value) || 0;
            const condicio = condicioSelect.value;
            const factors = { 'excel·lent': 0.70, 'bo': 0.50, 'acceptable': 0.30, 'deteriorat': 0.15 };
            const factor = factors[condicio] || 0.50;
            const suggerit = original > 0 ? Math.round(original * factor * 100) / 100 : 0;
            preuSugInput.value = suggerit.toFixed(2);
        }
        if (preuOrigInput) preuOrigInput.addEventListener('input', actualitzaPreuSuggerit);
        if (condicioSelect) condicioSelect.addEventListener('change', actualitzaPreuSuggerit);

        document.addEventListener('DOMContentLoaded', actualitzaPreuSuggerit);

        window.addEventListener('beforeprint', function () {
            const imgs = Array.from(document.querySelectorAll('img[loading="lazy"]'));
            imgs.forEach(img => { img.loading = 'eager'; });
        });

        // Previsualització de foto al seleccionar arxiu
        const fotoInput = document.getElementById('foto');
        const fotoPreview = document.getElementById('fotoPreview');
        const fotoPreviewImg = document.getElementById('fotoPreviewImg');
        const fotoPreviewCaption = document.getElementById('fotoPreviewCaption');

        const addFormDetails = document.querySelector('.inv-form-details');
        if (location.hash === '#afegir' && addFormDetails) addFormDetails.open = true;
        document.querySelectorAll('a[href="#afegir"]').forEach(link => {
            link.addEventListener('click', function () {
                if (addFormDetails) addFormDetails.open = true;
            });
        });

        if (fotoInput && fotoPreview && fotoPreviewImg) {
            fotoInput.addEventListener('change', function () {
                const file = this.files[0];
                if (!file) {
                    fotoPreview.style.display = 'none';
                    fotoPreviewImg.src = '';
                    if (fotoPreviewCaption) fotoPreviewCaption.textContent = '';
                    return;
                }
                if (!file.type.match('image.*')) {
                    fotoPreview.style.display = 'none';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function (e) {
                    fotoPreviewImg.src = e.target.result;
                    if (fotoPreviewCaption) {
                        fotoPreviewCaption.textContent = file.name + ' · ' + Math.round(file.size / 1024) + ' KB';
                    }
                    fotoPreview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            });
        }
    </script>
</body>
</html>
