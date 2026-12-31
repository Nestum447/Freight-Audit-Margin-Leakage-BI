<?php
require 'db.php';

$hoy = date('Y-m-d');
$transportistas = $pdo->query("SELECT DISTINCT transportista FROM auditoria_fletes ORDER BY transportista ASC")->fetchAll(PDO::FETCH_COLUMN);
$transpFiltro = $_GET['transportista'] ?? 'Todos';
$soloFugas = isset($_GET['fugas']) && $_GET['fugas'] === '1';

if ($transpFiltro !== 'Todos') {
    $stmt = $pdo->prepare("SELECT * FROM auditoria_fletes WHERE transportista = ? ORDER BY fecha DESC, id DESC");
    $stmt->execute([$transpFiltro]);
    $guiasRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $guiasRaw = $pdo->query("SELECT * FROM auditoria_fletes ORDER BY fecha DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

$totalMercancia = 0;
$totalPactado = 0;
$totalCobrado = 0;
$fugaTotal = 0;
$guiasConFuga = 0;

$porTransportista = [];
$porMotivo = [];

foreach ($guiasRaw as &$g) {
    $merc = floatval($g['valor_mercancia']);
    $pact = floatval($g['flete_pactado']);
    $fact = floatval($g['flete_facturado']);
    $ext = floatval($g['cargos_extra']);
    $cobrado = $fact + $ext;
    $fuga = $cobrado - $pact;
    $pctFlete = $merc > 0 ? ($cobrado / $merc) * 100 : 0;

    $totalMercancia += $merc;
    $totalPactado += $pact;
    $totalCobrado += $cobrado;

    if ($fuga > 0.01) {
        $fugaTotal += $fuga;
        $guiasConFuga++;

        $mot = $g['motivo_extra'] ?: 'Otro Sobrecosto';
        if (!isset($porMotivo[$mot])) $porMotivo[$mot] = 0;
        $porMotivo[$mot] += $fuga;
    }

    $tr = $g['transportista'];
    if (!isset($porTransportista[$tr])) {
        $porTransportista[$tr] = ['pactado' => 0, 'cobrado' => 0, 'fuga' => 0];
    }
    $porTransportista[$tr]['pactado'] += $pact;
    $porTransportista[$tr]['cobrado'] += $cobrado;
    if ($fuga > 0.01) $porTransportista[$tr]['fuga'] += $fuga;

    $g['total_cobrado'] = $cobrado;
    $g['fuga'] = $fuga;
    $g['pct_flete'] = $pctFlete;
}
unset($g);

$incidenciaFleteGlobal = $totalMercancia > 0 ? ($totalCobrado / $totalMercancia) * 100 : 0;
$tasaGuiasObservadas = count($guiasRaw) > 0 ? ($guiasConFuga / count($guiasRaw)) * 100 : 0;

if ($soloFugas) {
    $guiasTabla = array_filter($guiasRaw, fn($x) => $x['fuga'] > 0.01);
} else {
    $guiasTabla = $guiasRaw;
}

// Datos Chart.js: Pactado vs Cobrado por Transportista
$labelsTr = json_encode(array_keys($porTransportista));
$dataPactTr = json_encode(array_map(fn($x) => round($x['pactado'], 2), $porTransportista));
$dataCobTr = json_encode(array_map(fn($x) => round($x['cobrado'], 2), $porTransportista));

// Datos Chart.js: Donut Causas de Fuga
$labelsMotivo = json_encode(array_keys($porMotivo));
$dataMotivo = json_encode(array_map(fn($x) => round($x, 2), array_values($porMotivo)));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Freight Audit & Margin Leakage | Executive BI</title>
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
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background:
                radial-gradient(ellipse 80% 50% at 15% -10%, rgba(244, 63, 94, 0.11), transparent),
                radial-gradient(ellipse 60% 45% at 85% 0%, rgba(56, 189, 248, 0.13), transparent),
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
            background: linear-gradient(135deg, rgba(244,63,94,0.22), rgba(56,189,248,0.2));
            border: 1px solid var(--border-glow);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.35rem;
            box-shadow: 0 0 20px rgba(244, 63, 94, 0.15);
        }
        .brand h1 {
            margin: 0;
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            background: linear-gradient(90deg, #ffffff 20%, #fda4af 100%);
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

        /* Leakage Alert Banner */
        .leak-banner {
            background: linear-gradient(135deg, rgba(244, 63, 94, 0.16), rgba(15, 23, 42, 0.85));
            backdrop-filter: blur(14px);
            border: 1px solid rgba(244, 63, 94, 0.38);
            border-radius: 16px;
            padding: 18px 24px;
            margin-bottom: 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .leak-title { font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.06em; color: #fda4af; font-weight: 700; }
        .leak-amount { font-size: 2rem; font-weight: 800; color: #fff; margin: 2px 0; font-variant-numeric: tabular-nums; }
        .leak-sub { font-size: 0.82rem; color: var(--text-secondary); }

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
        }
        .kpi-head { display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem; color: var(--text-secondary); font-weight: 600; }
        .kpi-val { font-size: 1.75rem; font-weight: 800; margin: 8px 0 6px 0; font-variant-numeric: tabular-nums; }
        .kpi-foot { font-size: 0.76rem; color: var(--text-secondary); }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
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
        input, select {
            width: 100%;
            padding: 9px 11px;
            background: rgba(6, 9, 19, 0.75);
            border: 1px solid var(--border-glass);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 0.84rem;
            margin-bottom: 9px;
        }
        input:focus, select:focus { outline: none; border-color: var(--cyan); }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; }

        /* Table */
        table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
        th, td { padding: 11px 10px; text-align: left; border-bottom: 1px solid var(--border-glass); }
        th { color: var(--text-secondary); font-size: 0.74rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.04em; }
        tr:hover td { background: rgba(30, 41, 59, 0.35); }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .badge { padding: 3px 9px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; display: inline-block; }
        .b-ok { background: rgba(16, 185, 129, 0.15); color: #34d399; }
        .b-warn { background: rgba(245, 158, 11, 0.16); color: #fbbf24; }
        .b-err { background: rgba(244, 63, 94, 0.18); color: #fb7185; }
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
        .btn-icon.flag:hover { color: var(--amber); border-color: var(--amber); }
        .btn-icon.del:hover { color: var(--rose); border-color: var(--rose); }
    </style>
</head>
<body>
<div class="container">
    <!-- Top Bar -->
    <div class="topbar">
        <div class="brand-wrap">
            <div class="brand-icon">🔍</div>
            <div class="brand">
                <h1>Freight Audit & Margin Leakage BI</h1>
                <p>Auditoría automatizada de fletes facturados vs. tarifas pactadas y recuperación de sobrecostos</p>
            </div>
        </div>
        <div class="actions-bar">
            <button type="button" class="btn btn-primary" onclick="document.getElementById('csvDrawer').classList.toggle('open')">
                ⬆ Cargar CSV
            </button>
            <a href="acciones.php?accion=exportar_reclamos" class="btn btn-glass">⬇ Exportar Reclamos</a>
            <form action="acciones.php" method="POST" style="margin:0;">
                <input type="hidden" name="accion" value="restaurar_ejemplo">
                <button type="submit" class="btn btn-glass">↻ Demo</button>
            </form>
        </div>
    </div>

    <!-- CSV Drawer -->
    <div id="csvDrawer" class="csv-drawer">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <strong>📂 Importar liquidación de fletes para auditoría (CSV)</strong>
            <a href="ejemplo_auditoria_fletes.csv" download style="color:var(--cyan); font-size:0.82rem; text-decoration:none;">Descargar plantilla CSV</a>
        </div>
        <p style="font-size:0.79rem; color:var(--text-secondary); margin:6px 0 10px 0;">
            Columnas: <code>Guia_ID, Fecha, Ruta, Transportista, Valor_Mercancia, Flete_Pactado, Flete_Facturado, Cargos_Extra, Motivo_Extra</code>
        </p>
        <form action="acciones.php" method="POST" enctype="multipart/form-data" class="csv-grid">
            <input type="hidden" name="accion" value="subir_csv">
            <input type="file" name="archivo_csv" accept=".csv" required style="width:auto; margin:0; flex:1; min-width:220px;">
            <label style="display:flex; align-items:center; gap:6px; font-size:0.82rem; color:var(--text-secondary); cursor:pointer;">
                <input type="checkbox" name="reemplazar_datos" checked style="width:auto; margin:0;">
                Reemplazar auditoría actual
            </label>
            <button type="submit" class="btn btn-primary">Auditar Archivo</button>
        </form>
    </div>

    <!-- Segment Bar -->
    <div class="segment-bar">
        <div class="filter-pills">
            <a href="?transportista=Todos" class="pill <?= ($transpFiltro === 'Todos' && !$soloFugas) ? 'active' : '' ?>">Todos los transportistas</a>
            <?php foreach ($transportistas as $tr): ?>
                <a href="?transportista=<?= urlencode($tr) ?>" class="pill <?= ($transpFiltro === $tr && !$soloFugas) ? 'active' : '' ?>">
                    <?= htmlspecialchars($tr) ?>
                </a>
            <?php endforeach; ?>
            <a href="?fugas=1" class="pill pill-alert <?= $soloFugas ? 'active' : '' ?>">
                🚨 Solo Sobrecostos (<?= $guiasConFuga ?>)
            </a>
        </div>
        <div class="live-pill">
            <span class="dot-live"></span> Control Preventivo • SQLite Live
        </div>
    </div>

    <!-- Leakage Alert Banner -->
    <div class="leak-banner">
        <div>
            <div class="leak-title">🚨 Fuga de Margen Detectada en Fletes (Monto Recuperable)</div>
            <div class="leak-amount">$<?= number_format($fugaTotal, 2) ?></div>
            <div class="leak-sub">
                Detectado en <strong><?= $guiasConFuga ?> de <?= count($guiasRaw) ?> guías auditadas</strong> (<?= number_format($tasaGuiasObservadas, 1) ?>% con desviación tarifaria o cargos no pactados)
            </div>
        </div>
        <div>
            <a href="acciones.php?accion=exportar_reclamos" class="btn btn-primary">📄 Descargar Nota de Débito / Reclamo (.CSV)</a>
        </div>
    </div>

    <!-- 4 KPIs -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-head"><span>Flete Pactado (Contrato)</span><span>📑</span></div>
            <div class="kpi-val">$<?= number_format($totalPactado, 2) ?></div>
            <div class="kpi-foot">Tarifa base autorizada</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-head"><span>Total Cobrado + Extras</span><span>🧾</span></div>
            <div class="kpi-val" style="color: <?= $fugaTotal > 0 ? 'var(--amber)' : 'var(--emerald)' ?>;">
                $<?= number_format($totalCobrado, 2) ?>
            </div>
            <div class="kpi-foot">Incluye facturación y recargos</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-head"><span>Incidencia Flete / Venta</span><span>📉</span></div>
            <div class="kpi-val" style="color:var(--cyan);"><?= number_format($incidenciaFleteGlobal, 2) ?>%</div>
            <div class="kpi-foot">Sobre $<?= number_format($totalMercancia, 0) ?> transportados</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-head"><span>Guías Conformes</span><span>✅</span></div>
            <div class="kpi-val" style="color:var(--emerald);"><?= count($guiasRaw) - $guiasConFuga ?></div>
            <div class="kpi-foot">Sin desviación frente a tarifa</div>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="charts-grid">
        <div class="card">
            <h3 class="card-title">Flete Pactado vs. Total Cobrado por Transportista ($)</h3>
            <canvas id="carrierChart" height="125"></canvas>
        </div>
        <div class="card">
            <h3 class="card-title">Desglose de Fuga por Causa ($)</h3>
            <canvas id="leakDonut" height="175"></canvas>
        </div>
    </div>

    <!-- Bottom Grid -->
    <div class="bottom-grid">
        <div class="card">
            <h3 class="card-title">➕ Auditar Guía Manual</h3>
            <form action="acciones.php" method="POST">
                <input type="hidden" name="accion" value="agregar_manual">
                <div class="row-2">
                    <input type="text" name="guia_id" placeholder="Guía (GUIA-811)" required>
                    <input type="date" name="fecha" value="<?= $hoy ?>" required>
                </div>
                <input type="text" name="ruta" placeholder="Ruta (ej. Occidente - Sonsonate)" required>
                <input type="text" name="transportista" placeholder="Transportista" required>
                <input type="number" step="0.01" name="valor_mercancia" placeholder="Valor Mercancía ($)" required>
                <div class="row-3">
                    <input type="number" step="0.01" name="flete_pactado" placeholder="Pactado ($)" required title="Flete Pactado">
                    <input type="number" step="0.01" name="flete_facturado" placeholder="Facturado ($)" required title="Flete Facturado">
                    <input type="number" step="0.01" name="cargos_extra" placeholder="Extras ($)" value="0" required title="Cargos Extra">
                </div>
                <select name="motivo_extra">
                    <option value="Sin Novedad">Motivo: Sin Novedad</option>
                    <option value="Tarifa Fuera de Contrato">Tarifa Fuera de Contrato</option>
                    <option value="Estadías / Demoras">Estadías / Demoras</option>
                    <option value="Sobrepeso No Autorizado">Sobrepeso No Autorizado</option>
                    <option value="Entrega Fallida / Reenvío">Entrega Fallida / Reenvío</option>
                </select>
                <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">Registrar y Auditar</button>
            </form>
        </div>

        <div class="card">
            <h3 class="card-title">
                <span>Detalle de Liquidaciones y Hallazgos de Flete</span>
                <span style="font-size:0.78rem; color:var(--text-secondary); font-weight:500;"><?= count($guiasTabla) ?> guías</span>
            </h3>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Guía / Ruta</th>
                            <th>Transportista</th>
                            <th class="num">Pactado</th>
                            <th class="num">Cobrado</th>
                            <th class="num">Fuga ($)</th>
                            <th>Causa</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($guiasTabla)): ?>
                            <tr><td colspan="8" style="text-align:center; color:var(--text-secondary);">No hay guías que coincidan con el filtro.</td></tr>
                        <?php else: ?>
                            <?php foreach ($guiasTabla as $g): 
                                $fuga = $g['fuga'];
                                $stClass = match($g['estado_reclamo']) {
                                    'Conforme' => 'b-ok',
                                    'En Reclamo' => 'b-warn',
                                    default => 'b-err'
                                };
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($g['guia_id']) ?></strong>
                                    <div style="font-size:0.75rem; color:var(--text-secondary);"><?= htmlspecialchars($g['ruta']) ?></div>
                                </td>
                                <td><?= htmlspecialchars($g['transportista']) ?></td>
                                <td class="num">$<?= number_format($g['flete_pactado'], 2) ?></td>
                                <td class="num">$<?= number_format($g['total_cobrado'], 2) ?></td>
                                <td class="num" style="font-weight:800; color: <?= $fuga > 0.01 ? 'var(--rose)' : 'var(--emerald)' ?>;">
                                    <?= $fuga > 0.01 ? '+$' . number_format($fuga, 2) : '$0.00' ?>
                                </td>
                                <td style="font-size:0.8rem;"><?= htmlspecialchars($g['motivo_extra']) ?></td>
                                <td><span class="badge <?= $stClass ?>"><?= htmlspecialchars($g['estado_reclamo']) ?></span></td>
                                <td>
                                    <div class="action-btns">
                                        <?php if ($fuga > 0.01 && $g['estado_reclamo'] === 'Pendiente'): ?>
                                        <form action="acciones.php" method="POST" style="margin:0;">
                                            <input type="hidden" name="accion" value="marcar_reclamo">
                                            <input type="hidden" name="id" value="<?= $g['id'] ?>">
                                            <button type="submit" class="btn-icon flag" title="Escalar a Reclamo Formal">⚑</button>
                                        </form>
                                        <?php endif; ?>
                                        <form action="acciones.php" method="POST" style="margin:0;">
                                            <input type="hidden" name="accion" value="eliminar_id">
                                            <input type="hidden" name="id" value="<?= $g['id'] ?>">
                                            <button type="submit" class="btn-icon del" title="Eliminar registro">✕</button>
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
// Grouped Bar Chart: Pactado vs Cobrado
new Chart(document.getElementById('carrierChart'), {
    type: 'bar',
    data: {
        labels: <?= $labelsTr ?>,
        datasets: [
            {
                label: 'Flete Pactado ($)',
                data: <?= $dataPactTr ?>,
                backgroundColor: '#334155',
                borderRadius: 5
            },
            {
                label: 'Total Cobrado + Extras ($)',
                data: <?= $dataCobTr ?>,
                backgroundColor: '#38bdf8',
                borderRadius: 5
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { labels: { color: '#cbd5e1', usePointStyle: true } }
        },
        scales: {
            x: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.08)' } },
            y: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.08)' }, beginAtZero: true }
        }
    }
});

// Doughnut Chart: Causas de Fuga
new Chart(document.getElementById('leakDonut'), {
    type: 'doughnut',
    data: {
        labels: <?= $labelsMotivo ?>,
        datasets: [{
            data: <?= $dataMotivo ?>,
            backgroundColor: ['#f43f5e', '#f59e0b', '#8b5cf6', '#06b6d4'],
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
