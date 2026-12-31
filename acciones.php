<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'subir_csv' && isset($_FILES['archivo_csv']) && $_FILES['archivo_csv']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['archivo_csv']['tmp_name'];
        $reemplazar = isset($_POST['reemplazar_datos']);

        if (($handle = fopen($tmpName, 'r')) !== false) {
            $primeraLinea = fgets($handle);
            $delimitador = (substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',')) ? ';' : ',';
            rewind($handle);

            fgetcsv($handle, 1000, $delimitador);

            if ($reemplazar) {
                $pdo->exec("DELETE FROM auditoria_fletes");
            }

            $stmt = $pdo->prepare("INSERT INTO auditoria_fletes (guia_id, fecha, ruta, transportista, valor_mercancia, flete_pactado, flete_facturado, cargos_extra, motivo_extra, estado_reclamo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $pdo->beginTransaction();

            while (($data = fgetcsv($handle, 1000, $delimitador)) !== false) {
                if (count($data) >= 8 && !empty(trim($data[0]))) {
                    $guia = trim($data[0]);
                    $fecha = trim($data[1]);
                    $ruta = trim($data[2]);
                    $transp = trim($data[3]);
                    $valMerc = floatval(str_replace(['$', ','], '', $data[4]));
                    $pactado = floatval(str_replace(['$', ','], '', $data[5]));
                    $facturado = floatval(str_replace(['$', ','], '', $data[6]));
                    $extra = floatval(str_replace(['$', ','], '', $data[7]));
                    $motivo = isset($data[8]) && !empty(trim($data[8])) ? trim($data[8]) : (($facturado + $extra > $pactado) ? 'Desviación Tarifa' : 'Sin Novedad');
                    $fuga = ($facturado + $extra) - $pactado;
                    $estado = isset($data[9]) && !empty(trim($data[9])) ? trim($data[9]) : ($fuga > 0.01 ? 'Pendiente' : 'Conforme');

                    $stmt->execute([$guia, $fecha, $ruta, $transp, $valMerc, $pactado, $facturado, $extra, $motivo, $estado]);
                }
            }
            $pdo->commit();
            fclose($handle);
        }
    }

    if ($accion === 'agregar_manual') {
        $guia = trim($_POST['guia_id'] ?? '');
        $fecha = trim($_POST['fecha'] ?? date('Y-m-d'));
        $ruta = trim($_POST['ruta'] ?? '');
        $transp = trim($_POST['transportista'] ?? '');
        $valMerc = floatval($_POST['valor_mercancia'] ?? 0);
        $pactado = floatval($_POST['flete_pactado'] ?? 0);
        $facturado = floatval($_POST['flete_facturado'] ?? 0);
        $extra = floatval($_POST['cargos_extra'] ?? 0);
        $motivo = trim($_POST['motivo_extra'] ?? 'Sin Novedad');

        $fuga = ($facturado + $extra) - $pactado;
        $estado = $fuga > 0.01 ? 'Pendiente' : 'Conforme';

        if ($guia && $ruta && $transp) {
            $stmt = $pdo->prepare("INSERT INTO auditoria_fletes (guia_id, fecha, ruta, transportista, valor_mercancia, flete_pactado, flete_facturado, cargos_extra, motivo_extra, estado_reclamo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$guia, $fecha, $ruta, $transp, $valMerc, $pactado, $facturado, $extra, $motivo, $estado]);
        }
    }

    if ($accion === 'marcar_reclamo') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE auditoria_fletes SET estado_reclamo = 'En Reclamo' WHERE id = ?");
            $stmt->execute([$id]);
        }
    }

    if ($accion === 'eliminar_id') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM auditoria_fletes WHERE id = ?");
            $stmt->execute([$id]);
        }
    }

    if ($accion === 'restaurar_ejemplo') {
        $pdo->exec("DELETE FROM auditoria_fletes");
        @unlink(__DIR__ . '/freight_audit_bi.sqlite');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['accion'] ?? '') === 'exportar_reclamos') {
    $rows = $pdo->query("SELECT * FROM auditoria_fletes ORDER BY fecha DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=reporte_reclamo_fletes_auditoria.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Guia_ID', 'Fecha', 'Ruta', 'Transportista', 'Valor_Mercancia', 'Flete_Pactado', 'Flete_Facturado', 'Cargos_Extra', 'Total_Cobrado', 'Fuga_Sobrecosto', 'Motivo', 'Estado_Auditoria']);

    foreach ($rows as $r) {
        $totalCobrado = floatval($r['flete_facturado']) + floatval($r['cargos_extra']);
        $fuga = $totalCobrado - floatval($r['flete_pactado']);
        if ($fuga > 0.01) {
            fputcsv($out, [
                $r['guia_id'],
                $r['fecha'],
                $r['ruta'],
                $r['transportista'],
                $r['valor_mercancia'],
                $r['flete_pactado'],
                $r['flete_facturado'],
                $r['cargos_extra'],
                round($totalCobrado, 2),
                round($fuga, 2),
                $r['motivo_extra'],
                $r['estado_reclamo']
            ]);
        }
    }
    fclose($out);
    exit;
}

header("Location: index.php");
exit;
