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
                $pdo->exec("DELETE FROM hallazgos_auditoria");
            }

            $stmt = $pdo->prepare("INSERT INTO hallazgos_auditoria (hallazgo_id, area, norma_control, descripcion, severidad, fecha_compromiso, estado, responsable) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $pdo->beginTransaction();

            while (($data = fgetcsv($handle, 1000, $delimitador)) !== false) {
                if (count($data) >= 8 && !empty(trim($data[0]))) {
                    $hid = trim($data[0]);
                    $area = trim($data[1]);
                    $norma = trim($data[2]);
                    $desc = trim($data[3]);
                    $sev = ucfirst(strtolower(trim($data[4])));
                    if (!in_array($sev, ['Alta', 'Media', 'Baja'])) $sev = 'Media';
                    $fecha = trim($data[5]);
                    $estado = trim($data[6]);
                    $resp = trim($data[7]);

                    $stmt->execute([$hid, $area, $norma, $desc, $sev, $fecha, $estado, $resp]);
                }
            }
            $pdo->commit();
            fclose($handle);
        }
    }

    if ($accion === 'agregar_manual') {
        $hid = trim($_POST['hallazgo_id'] ?? '');
        $area = trim($_POST['area'] ?? '');
        $norma = trim($_POST['norma_control'] ?? '');
        $desc = trim($_POST['descripcion'] ?? '');
        $sev = trim($_POST['severidad'] ?? 'Media');
        $fecha = trim($_POST['fecha_compromiso'] ?? date('Y-m-d'));
        $estado = trim($_POST['estado'] ?? 'Abierto');
        $resp = trim($_POST['responsable'] ?? '');

        if ($hid && $area && $desc) {
            $stmt = $pdo->prepare("INSERT INTO hallazgos_auditoria (hallazgo_id, area, norma_control, descripcion, severidad, fecha_compromiso, estado, responsable) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$hid, $area, $norma, $desc, $sev, $fecha, $estado, $resp]);
        }
    }

    if ($accion === 'cerrar_id') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE hallazgos_auditoria SET estado = 'Cerrado' WHERE id = ?");
            $stmt->execute([$id]);
        }
    }

    if ($accion === 'eliminar_id') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM hallazgos_auditoria WHERE id = ?");
            $stmt->execute([$id]);
        }
    }

    if ($accion === 'restaurar_ejemplo') {
        $pdo->exec("DELETE FROM hallazgos_auditoria");
        @unlink(__DIR__ . '/governance_compliance.sqlite');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['accion'] ?? '') === 'exportar_csv') {
    $rows = $pdo->query("SELECT * FROM hallazgos_auditoria ORDER BY fecha_compromiso ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=minuta_auditoria_compliance.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Hallazgo_ID', 'Area', 'Norma_Control', 'Descripcion', 'Severidad', 'Fecha_Compromiso', 'Estado', 'Situacion_SLA', 'Responsable']);

    $hoy = date('Y-m-d');
    foreach ($rows as $r) {
        $vencido = ($r['estado'] !== 'Cerrado' && $r['fecha_compromiso'] < $hoy);
        $sla = $r['estado'] === 'Cerrado' ? 'Remediado' : ($vencido ? 'Vencido' : 'En Plazo');
        fputcsv($out, [
            $r['hallazgo_id'],
            $r['area'],
            $r['norma_control'],
            $r['descripcion'],
            $r['severidad'],
            $r['fecha_compromiso'],
            $r['estado'],
            $sla,
            $r['responsable']
        ]);
    }
    fclose($out);
    exit;
}

header("Location: index.php");
exit;
