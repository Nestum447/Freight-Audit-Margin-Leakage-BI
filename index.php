<?php
require 'db.php';

$hoy = date('Y-m-d');
$areasDisponibles = $pdo->query("SELECT DISTINCT area FROM hallazgos_auditoria ORDER BY area ASC")->fetchAll(PDO::FETCH_COLUMN);
$areaFiltro = $_GET['area'] ?? 'Todas';
$soloVencidos = isset($_GET['vencidos']) && $_GET['vencidos'] === '1';

if ($areaFiltro !== 'Todas') {
    $stmt = $pdo->prepare("SELECT * FROM hallazgos_auditoria WHERE area = ? ORDER BY fecha_compromiso ASC, id DESC");
    $stmt->execute([$areaFiltro]);
    $hallazgosRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $hallazgosRaw = $pdo->query("SELECT * FROM hallazgos_auditoria ORDER BY fecha_compromiso ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

$totalHallazgos = count($hallazgosRaw);
$countCerrados = 0;
$countEnProceso = 0;
$countAbiertos = 0;
$countVencidos = 0;
$countAltaAbiertos = 0;

$porArea = [];

foreach ($hallazgosRaw as &$h) {
    $esCerrado = ($h['estado'] === 'Cerrado');
    $esVencido = (!$esCerrado && $h['fecha_compromiso'] < $hoy);

    $dtComp = new DateTime($h['fecha_compromiso']);
    $dtHoy = new DateTime($hoy);
    $diasDiff = (int)$dtHoy->diff($dtComp)->format('%r%a'); // negativo = vencido

    if ($esCerrado) {
        $countCerrados++;
    } elseif ($h['estado'] === 'En Proceso') {
        $countEnProceso++;
    } else {
        $countAbiertos++;
    }

    if ($esVencido) $countVencidos++;
    if (!$esCerrado && $h['severidad'] === 'Alta') $countAltaAbiertos++;

    $ar = $h['area'];
    if (!isset($porArea[$ar])) {
        $porArea[$ar] = ['total' => 0, 'cerrados' => 0, 'abiertos' => 0];
    }
    $porArea[$ar]['total']++;
    if ($esCerrado) $porArea[$ar]['cerrados']++;
    else $porArea[$ar]['abiertos']++;

    $h['es_vencido'] = $esVencido;
    $h['dias_diff'] = $diasDiff;
}
unset($h);

$tasaCumplimiento = $totalHallazgos > 0 ? ($countCerrados / $totalHallazgos) * 100 : 100;

if ($soloVencidos) {
    $hallazgosTabla = array_filter($hallazgosRaw, fn($x) => $x['es_vencido']);
} else {
    $hallazgosTabla = $hallazgosRaw;
}

// Datos Chart.js: Cumplimiento por Área (Barras Apiladas)
$labelsAreas = json_encode(array_keys($porArea));
$dataCerradosArea = json_encode(array_map(fn($x) => $x['cerrados'], $porArea));
$dataPendientesArea = json_encode(array_map(fn($x) => $x['abiertos'], $porArea));

// Datos Chart.js: Donut Estado General
$dataDonutEstado = json_encode([$countCerrados, $countEnProceso, $countAbiertos]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Governance & Compliance Radar | Executive BI</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --bg-base: #060913;
            --bg-surface: rgba(15, 23, 42, 0.78);
            --border-glass: rgba(148, 163, 184, 0.14);
            --border-glow: rgba(56, 189, 248, 0.35);
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --blue: #3b82f6;
            --cyan: #22d3ee;
            --emerald: #10b981;
            --amber: #f59e0b;
            --rose: #f43f5e;
            --violet: #8b5cf6;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background:
                radial-gradient(ellipse 80% 50% at 15% -10%, rgba(56, 189, 248, 0.14), transparent),
                radial-gradient(ellipse 60% 45% at 85% 0%, rgba(16, 185, 129, 0.10), transparent),
                var(--bg-base);
            color: var(--text-primary);
            margin: 0;
            padding: 26px;
            min-height: 100vh;
        }
        .container { max-width: 1360px; margin: 0 auto; }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 22px;
        }
        .brand-wrap { display: flex; align-items: center; gap: 14px; }
        .brand-icon {
            width: 44px; height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, rgba(16,185,129,0.22), rgba(56,189,248,0.2));
            border: 1px solid var(--border-glow);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.35rem;
            box-shadow: 0 0 20px rgba(16, 185, 129, 0.15);
        }
        .brand h1 {
            margin: 0;
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            background: linear-gradient(90deg, #ffffff 20%, #6ee7b7 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .brand p { margin: 3px 0 0 0; color: var(--text-secondary); font-size: 0.88rem; }

        .actions-bar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .btn {
            padding: 9px 15px;
            border-radius: 9px;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid var(--border-glass);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            backdrop-filter: blur(10px);
            transition: all 0.18s ease;
        }
        .btn-primary {
            background: linear-gradient(135deg, #2563eb, #0284c7);
            color: #fff;
            border-color: rgba(56, 189, 248, 0.4);
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
        }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(37, 99, 235, 0.45); }
        .btn-glass { background: var(--bg-surface); color: var(--text-primary); }
        .btn-glass:hover { border-color: rgba(148, 163, 184, 0.35); background: rgba(30, 41, 59, 0.85); }

        .segment-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 22px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border-glass);
        }
        .filter-pills { display: flex; gap: 8px; flex-wrap: wrap; }
        .pill {
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 0.81rem;
            font-weight: 600;
            text-decoration: none;
            color: var(--text-secondary);
            background: var(--bg-surface);
            border: 1px solid var(--border-glass);
            transition: all 0.15s ease;
        }
        .pill:hover { color: #fff; border-color: rgba(148, 163, 184, 0.35); }
        .pill.active {
            background: rgba(34, 211, 238, 0.14);
            color: var(--cyan);
            border-color: rgba(34, 211, 238, 0.45);
        }
        .pill-alert.active {
            background: rgba(244, 63, 94, 0.18);
            color: #fb7185;
            border-color: rgba(244, 63, 94, 0.5);
        }
        .live-pill {
            font-size: 0.76rem;
            color: var(--emerald);
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.25);
            padding: 5px 12px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
        }
        .dot-live { width: 7px; height: 7px; border-radius: 50%; background: var(--emerald); box-shadow: 0 0 8px var(--emerald); }

        .csv-drawer {
            background: var(--bg-surface);
            backdrop-filter: blur(14px);
            border: 1px solid var(--border-glow);
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 22px;
            display: none;
        }
        .csv-drawer.open { display: block; }
        .csv-grid { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; margin-top: 10px; }

        /* 4 KPI Cards */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }
        .kpi-card {
            background: var(--bg-surface);
            backdrop-filter: blur(12px);
            border: 1px solid var(--border-glass);
            border-radius: 14px;
            padding: 18px 20px;
            position: relative;
            overflow: hidden;
        }
        .kpi-card::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 3px;
            background: linear-gradient(90deg, var(--emerald), var(--cyan));
        }
        .kpi-head { display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem; color: var(--text-secondary); font-weight: 600; }
        .kpi-val { font-size: 1.85rem; font-weight: 800; margin: 8px 0 6px 0; font-variant-numeric: tabular-nums; }
        .kpi-foot { font-size: 0.76rem; color: var(--text-secondary); }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: 1.55fr 1fr;
            gap: 18px;
            margin-bottom: 22px;
        }
        @media (max-width: 960px) { .charts-grid { grid-template-columns: 1fr; } }

        /* Bottom Grid */
        .bottom-grid {
            display: grid;
            grid-template-columns: 340px 1fr;
            gap: 18px;
        }
        @media (max-width: 1024px) { .bottom-grid { grid-template-columns: 1fr; } }

        .card {
            background: var(--bg-surface);
            backdrop-filter: blur(12px);
            border: 1px solid var(--border-glass);
            border-radius: 14px;
            padding: 20px;
        }
        .card-title {
            font-size: 0.96rem;
            font-weight: 700;
            margin: 0 0 16px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Forms */
        input, select, textarea {
            width: 100%;
            padding: 9px 11px;
            background: rgba(6, 9, 19, 0.75);
            border: 1px solid var(--border-glass);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 0.84rem;
            margin-bottom: 9px;
            font-family: inherit;
        }
        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--cyan); }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }

        /* Table */
        table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
        th, td { padding: 11px 10px; text-align: left; border-bottom: 1px solid var(--border-glass); vertical-align: top; }
        th { color: var(--text-secondary); font-size: 0.74rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.04em; }
        tr:hover td { background: rgba(30, 41, 59, 0.35); }
        .badge { padding: 3px 9px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; display: inline-block; }
        .sev-alta { background: rgba(244, 63, 94, 0.18); color: #fb7185; border: 1px solid rgba(244, 63, 94, 0.35); }
        .sev-media { background: rgba(245, 158, 11, 0.16); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.35); }
        .sev-baja { background: rgba(56, 189, 248, 0.14); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3); }

        .st-cerrado { background: rgba(16, 185, 129, 0.15); color: #34d399; }
        .st-proceso { background: rgba(59, 130, 246, 0.16); color: #60a5fa; }
        .st-abierto { background: rgba(148, 163, 184, 0.16); color: #cbd5e1; }

        .action-btns { display: flex; gap: 4px; align-items: center; }
        .btn-icon {
            background: rgba(30, 41, 59, 0.7);
            border: 1px solid var(--border-glass);
            color: var(--text-secondary);
            cursor: pointer;
            font-size: 0.78rem;
            padding: 4px 7px;
            border-radius: 6px;
        }
        .btn-icon.check:hover { color: var(--emerald); border-color: var(--emerald); }
        .btn-icon.del:hover { color: var(--rose); border-color: var(--rose); }
    </style>
</head>
<body>
<div class="container">
    <!-- Top Bar -->
    <div class="topbar">
        <div class="brand-wrap">
            <div class="brand-icon">🛡️</div>
            <div class="brand">
                <h1>Governance & Compliance Radar BI</h1>
                <p>Auditoría continua, control normativo (SOX / ISO) y seguimiento de remediación de hallazgos</p>
            </div>
        </div>
        <div class="actions-bar">
            <button type="button" class="btn btn-primary" onclick="document.getElementById('csvDrawer').classList.toggle('open')">
                ⬆ Cargar CSV
            </button>
            <a href="acciones.php?accion=exportar_csv" class="btn btn-glass">⬇ Exportar Minuta</a>
            <form action="acciones.php" method="POST" style="margin:0;">
                <input type="hidden" name="accion" value="restaurar_ejemplo">
                <button type="submit" class="btn btn-glass">↻ Demo</button>
            </form>
        </div>
    </div>

    <!-- CSV Drawer -->
    <div id="csvDrawer" class="csv-drawer">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <strong>📂 Importar matriz de hallazgos de auditoría (CSV)</strong>
            <a href="ejemplo_compliance.csv" download style="color:var(--cyan); font-size:0.82rem; text-decoration:none;">Descargar plantilla CSV</a>
        </div>
        <p style="font-size:0.79rem; color:var(--text-secondary); margin:6px 0 10px 0;">
            Columnas: <code>Hallazgo_ID, Area, Norma_Control, Descripcion, Severidad(Alta/Media/Baja), Fecha_Compromiso, Estado(Abierto/En Proceso/Cerrado), Responsable</code>
        </p>
        <form action="acciones.php" method="POST" enctype="multipart/form-data" class="csv-grid">
            <input type="hidden" name="accion" value="subir_csv">
            <input type="file" name="archivo_csv" accept=".csv" required style="width:auto; margin:0; flex:1; min-width:220px;">
            <label style="display:flex; align-items:center; gap:6px; font-size:0.82rem; color:var(--text-secondary); cursor:pointer;">
                <input type="checkbox" name="reemplazar_datos" checked style="width:auto; margin:0;">
                Reemplazar matriz actual
            </label>
            <button type="submit" class="btn btn-primary">Procesar Auditoría</button>
        </form>
    </div>

    <!-- Segment Bar -->
    <div class="segment-bar">
        <div class="filter-pills">
            <a href="?area=Todas" class="pill <?= ($areaFiltro === 'Todas' && !$soloVencidos) ? 'active' : '' ?>">Todas las áreas</a>
            <?php foreach ($areasDisponibles as $ar): ?>
                <a href="?area=<?= urlencode($ar) ?>" class="pill <?= ($areaFiltro === $ar && !$soloVencidos) ? 'active' : '' ?>">
                    <?= htmlspecialchars($ar) ?>
                </a>
            <?php endforeach; ?>
            <a href="?vencidos=1" class="pill pill-alert <?= $soloVencidos ? 'active' : '' ?>">
                ⚠ Solo Vencidos (<?= $countVencidos ?>)
            </a>
        </div>
        <div class="live-pill">
            <span class="dot-live"></span> Auditoría Continua • SQLite Live
        </div>
    </div>

    <!-- 4 KPIs -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-head"><span>Índice de Cumplimiento</span><span>📊</span></div>
            <div class="kpi-val" style="color: <?= $tasaCumplimiento >= 75 ? 'var(--emerald)' : ($tasaCumplimiento >= 40 ? 'var(--cyan)' : 'var(--amber)') ?>;">
                <?= number_format($tasaCumplimiento, 1) ?>%
            </div>
            <div class="kpi-foot"><?= $countCerrados ?> de <?= $totalHallazgos ?> hallazgos remediados</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-head"><span>Planes Vencidos (SLA)</span><span>⏰</span></div>
            <div class="kpi-val" style="color: <?= $countVencidos > 0 ? 'var(--rose)' : 'var(--emerald)' ?>;">
                <?= $countVencidos ?>
            </div>
            <div class="kpi-foot">Superaron fecha compromiso sin cierre</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-head"><span>Severidad Alta Pendientes</span><span>🔥</span></div>
            <div class="kpi-val" style="color: <?= $countAltaAbiertos > 0 ? 'var(--amber)' : 'var(--emerald)' ?>;">
                <?= $countAltaAbiertos ?>
            </div>
            <div class="kpi-foot">Controles críticos en remediación</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-head"><span>En Ejecución / Abiertos</span><span>📋</span></div>
            <div class="kpi-val"><?= $countEnProceso + $countAbiertos ?></div>
            <div class="kpi-foot"><?= $countEnProceso ?> en proceso • <?= $countAbiertos ?> sin iniciar</div>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="charts-grid">
        <div class="card">
            <h3 class="card-title">Estado de Remediación por Área Auditada</h3>
            <canvas id="areaChart" height="125"></canvas>
        </div>
        <div class="card">
            <h3 class="card-title">Distribución Global de Hallazgos</h3>
            <canvas id="statusDonut" height="175"></canvas>
        </div>
    </div>

    <!-- Bottom Grid -->
    <div class="bottom-grid">
        <div class="card">
            <h3 class="card-title">➕ Registrar Hallazgo de Auditoría</h3>
            <form action="acciones.php" method="POST">
                <input type="hidden" name="accion" value="agregar_manual">
                <div class="row-2">
                    <input type="text" name="hallazgo_id" placeholder="ID (AUD-2026-11)" required>
                    <input type="text" name="area" placeholder="Área (Finanzas)" required>
                </div>
                <input type="text" name="norma_control" placeholder="Norma / Control (ej. SOX-404 / ISO-9001)" required>
                <textarea name="descripcion" rows="2" placeholder="Descripción detallada del hallazgo y brecha detectada..." required></textarea>
                <div class="row-2">
                    <select name="severidad">
                        <option value="Alta">Severidad: Alta</option>
                        <option value="Media" selected>Severidad: Media</option>
                        <option value="Baja">Severidad: Baja</option>
                    </select>
                    <input type="date" name="fecha_compromiso" value="<?= $hoy ?>" required title="Fecha Compromiso">
                </div>
                <div class="row-2">
                    <select name="estado">
                        <option value="Abierto">Abierto</option>
                        <option value="En Proceso">En Proceso</option>
                        <option value="Cerrado">Cerrado</option>
                    </select>
                    <input type="text" name="responsable" placeholder="Responsable" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">Guardar Hallazgo</button>
            </form>
        </div>

        <div class="card">
            <h3 class="card-title">
                <span>Bitácora de Hallazgos y Planes de Remediación</span>
                <span style="font-size:0.78rem; color:var(--text-secondary); font-weight:500;"><?= count($hallazgosTabla) ?> registros</span>
            </h3>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID / Norma</th>
                            <th>Área & Hallazgo</th>
                            <th>Severidad</th>
                            <th>Compromiso</th>
                            <th>Estado</th>
                            <th>Responsable</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($hallazgosTabla)): ?>
                            <tr><td colspan="7" style="text-align:center; color:var(--text-secondary);">No hay hallazgos en este filtro.</td></tr>
                        <?php else: ?>
                            <?php foreach ($hallazgosTabla as $h): 
                                $sevClass = match($h['severidad']) {
                                    'Alta' => 'sev-alta',
                                    'Baja' => 'sev-baja',
                                    default => 'sev-media'
                                };
                                $stClass = match($h['estado']) {
                                    'Cerrado' => 'st-cerrado',
                                    'En Proceso' => 'st-proceso',
                                    default => 'st-abierto'
                                };
                            ?>
                            <tr>
                                <td style="white-space:nowrap;">
                                    <strong><?= htmlspecialchars($h['hallazgo_id']) ?></strong>
                                    <div style="font-size:0.74rem; color:var(--cyan);"><?= htmlspecialchars($h['norma_control']) ?></div>
                                </td>
                                <td>
                                    <div style="font-size:0.75rem; color:var(--text-secondary); font-weight:700;"><?= htmlspecialchars($h['area']) ?></div>
                                    <div><?= htmlspecialchars($h['descripcion']) ?></div>
                                </td>
                                <td><span class="badge <?= $sevClass ?>"><?= htmlspecialchars($h['severidad']) ?></span></td>
                                <td style="white-space:nowrap;">
                                    <div><?= htmlspecialchars($h['fecha_compromiso']) ?></div>
                                    <?php if ($h['es_vencido']): ?>
                                        <span style="font-size:0.73rem; color:var(--rose); font-weight:700;">⚠ Vencido (<?= abs($h['dias_diff']) ?>d)</span>
                                    <?php elseif ($h['estado'] !== 'Cerrado'): ?>
                                        <span style="font-size:0.73rem; color:var(--text-secondary);">En <?= $h['dias_diff'] ?>d</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?= $stClass ?>"><?= htmlspecialchars($h['estado']) ?></span></td>
                                <td style="font-size:0.8rem;"><?= htmlspecialchars($h['responsable']) ?></td>
                                <td>
                                    <div class="action-btns">
                                        <?php if ($h['estado'] !== 'Cerrado'): ?>
                                        <form action="acciones.php" method="POST" style="margin:0;">
                                            <input type="hidden" name="accion" value="cerrar_id">
                                            <input type="hidden" name="id" value="<?= $h['id'] ?>">
                                            <button type="submit" class="btn-icon check" title="Marcar como Cerrado">✔</button>
                                        </form>
                                        <?php endif; ?>
                                        <form action="acciones.php" method="POST" style="margin:0;">
                                            <input type="hidden" name="accion" value="eliminar_id">
                                            <input type="hidden" name="id" value="<?= $h['id'] ?>">
                                            <button type="submit" class="btn-icon del" title="Eliminar hallazgo">✕</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Stacked Bar Chart: Remediación por Área
new Chart(document.getElementById('areaChart'), {
    type: 'bar',
    data: {
        labels: <?= $labelsAreas ?>,
        datasets: [
            {
                label: 'Cerrados / Remediados',
                data: <?= $dataCerradosArea ?>,
                backgroundColor: '#10b981',
                borderRadius: 4
            },
            {
                label: 'Pendientes (Abiertos / En Proceso)',
                data: <?= $dataPendientesArea ?>,
                backgroundColor: '#3b82f6',
                borderRadius: 4
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { labels: { color: '#cbd5e1', usePointStyle: true } }
        },
        scales: {
            x: { stacked: true, ticks: { color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.08)' } },
            y: { stacked: true, ticks: { color: '#94a3b8', stepSize: 1 }, grid: { color: 'rgba(148,163,184,0.08)' }, beginAtZero: true }
        }
    }
});

// Doughnut Chart: Estado Global
new Chart(document.getElementById('statusDonut'), {
    type: 'doughnut',
    data: {
        labels: ['Cerrado', 'En Proceso', 'Abierto'],
        datasets: [{
            data: <?= $dataDonutEstado ?>,
            backgroundColor: ['#10b981', '#3b82f6', '#64748b'],
            borderColor: '#0f172a',
            borderWidth: 3
        }]
    },
    options: {
        responsive: true,
        cutout: '68%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: { color: '#cbd5e1', padding: 14, usePointStyle: true }
            }
        }
    }
});
</script>
</body>
</html>
