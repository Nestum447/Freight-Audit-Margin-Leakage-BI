<?php
$dbFile = __DIR__ . '/governance_compliance.sqlite';
$esNueva = !file_exists($dbFile);

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("CREATE TABLE IF NOT EXISTS hallazgos_auditoria (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        hallazgo_id TEXT NOT NULL,
        area TEXT NOT NULL,
        norma_control TEXT NOT NULL,
        descripcion TEXT NOT NULL,
        severidad TEXT NOT NULL,
        fecha_compromiso TEXT NOT NULL,
        estado TEXT NOT NULL,
        responsable TEXT NOT NULL
    )");

    if ($esNueva) {
        $datosEjemplo = [
            ['AUD-2026-01', 'Finanzas y Tesorería', 'SOX-404 / Segregación', 'Usuario creador de proveedores tiene permisos de aprobación de pagos', 'Alta', '2026-12-20', 'Abierto', 'Gerente Contabilidad'],
            ['AUD-2026-02', 'Logística y Bodega', 'ISO-9001 / Control Stock', 'Ajustes de inventario mayores a $500 sin doble firma de auditoría', 'Alta', '2026-12-28', 'En Proceso', 'Jefe Almacén'],
            ['AUD-2026-03', 'Compras y Abastecimiento', 'Política Compras #12', 'Órdenes de compra fraccionadas debajo del umbral de licitación', 'Alta', '2026-12-15', 'Abierto', 'Coordinador Compras'],
            ['AUD-2026-04', 'TI y Seguridad', 'ISO-27001 / Accesos', 'Cuentas de ex-colaboradores activas en ERP por más de 48 horas', 'Alta', '2026-12-10', 'Cerrado', 'Administrador TI'],
            ['AUD-2026-05', 'Operaciones Planta', 'ISO-45001 / Seguridad', 'Registro incompleto de calibración en básculas de despacho', 'Media', '2027-01-12', 'En Proceso', 'Supervisor Calidad'],
            ['AUD-2026-06', 'Finanzas y Tesorería', 'NIC-2 / Valuación', 'Conciliación bancaria mensual cerrada fuera de los primeros 5 días hábiles', 'Media', '2026-12-22', 'Cerrado', 'Analista Tesorería'],
            ['AUD-2026-07', 'Logística y Bodega', 'BASC / Cadena Segura', 'Bitácora física de marchamos de contenedores sin respaldo digital', 'Media', '2026-12-26', 'Abierto', 'Coordinador Tráfico'],
            ['AUD-2026-08', 'Recursos Humanos', 'Normativa Laboral', 'Expedientes de capacitación anual pendientes de firma en turno nocturno', 'Baja', '2027-01-20', 'En Proceso', 'Especialista DO'],
            ['AUD-2026-09', 'Compras y Abastecimiento', 'ISO-9001 / Proveedores', 'Evaluación anual de proveedores críticos desactualizada en 3 rubros', 'Baja', '2026-12-18', 'Cerrado', 'Analista Compras'],
            ['AUD-2026-10', 'TI y Seguridad', 'ISO-27001 / Respaldos', 'Prueba trimestral de restauración de backups sin acta firmada', 'Media', '2027-01-08', 'Abierto', 'Soporte Infraestructura']
        ];

        $stmt = $pdo->prepare("INSERT INTO hallazgos_auditoria (hallazgo_id, area, norma_control, descripcion, severidad, fecha_compromiso, estado, responsable) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($datosEjemplo as $fila) {
            $stmt->execute($fila);
        }
    }
} catch (PDOException $e) {
    die("Error de conexión SQLite: " . $e->getMessage());
}
