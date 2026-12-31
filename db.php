<?php
$dbFile = __DIR__ . '/freight_audit_bi.sqlite';
$esNueva = !file_exists($dbFile);

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("CREATE TABLE IF NOT EXISTS auditoria_fletes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        guia_id TEXT NOT NULL,
        fecha TEXT NOT NULL,
        ruta TEXT NOT NULL,
        transportista TEXT NOT NULL,
        valor_mercancia REAL NOT NULL,
        flete_pactado REAL NOT NULL,
        flete_facturado REAL NOT NULL,
        cargos_extra REAL NOT NULL,
        motivo_extra TEXT NOT NULL,
        estado_reclamo TEXT NOT NULL DEFAULT 'Pendiente'
    )");

    if ($esNueva) {
        $datosEjemplo = [
            ['GUIA-801', '2026-12-22', 'Norte - San Salvador', 'TransCargo Express', 8500.00, 320.00, 320.00, 0.00, 'Sin Novedad', 'Conforme'],
            ['GUIA-802', '2026-12-23', 'Occidente - Sonsonate', 'Logística del Sur', 6200.00, 280.00, 345.00, 45.00, 'Tarifa Fuera de Contrato', 'En Reclamo'],
            ['GUIA-803', '2026-12-24', 'Oriente - San Miguel', 'Rápidos Logísticos', 11400.00, 450.00, 450.00, 120.00, 'Estadías / Demoras', 'Pendiente'],
            ['GUIA-804', '2026-12-26', 'Central - Santa Tecla', 'TransCargo Express', 5100.00, 190.00, 190.00, 0.00, 'Sin Novedad', 'Conforme'],
            ['GUIA-805', '2026-12-27', 'Occidente - Acajutla', 'Logística del Sur', 14800.00, 520.00, 590.00, 85.00, 'Sobrepeso No Autorizado', 'Pendiente'],
            ['GUIA-806', '2026-12-28', 'Oriente - Usulután', 'Rápidos Logísticos', 7300.00, 380.00, 380.00, 95.00, 'Entrega Fallida / Reenvío', 'En Reclamo'],
            ['GUIA-807', '2026-12-29', 'Norte - Santa Ana', 'TransCargo Express', 9200.00, 340.00, 375.00, 0.00, 'Tarifa Fuera de Contrato', 'Pendiente'],
            ['GUIA-808', '2026-12-30', 'Sur - La Libertad', 'Logística del Sur', 4900.00, 210.00, 210.00, 0.00, 'Sin Novedad', 'Conforme'],
            ['GUIA-809', '2026-12-30', 'Central - Soyapango', 'Rápidos Logísticos', 6800.00, 230.00, 230.00, 75.00, 'Estadías / Demoras', 'Pendiente'],
            ['GUIA-810', '2026-12-30', 'Occidente - Sonsonate', 'TransCargo Express', 10500.00, 310.00, 310.00, 0.00, 'Sin Novedad', 'Conforme']
        ];

        $stmt = $pdo->prepare("INSERT INTO auditoria_fletes (guia_id, fecha, ruta, transportista, valor_mercancia, flete_pactado, flete_facturado, cargos_extra, motivo_extra, estado_reclamo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($datosEjemplo as $fila) {
            $stmt->execute($fila);
        }
    }
} catch (PDOException $e) {
    die("Error de conexión SQLite: " . $e->getMessage());
}
