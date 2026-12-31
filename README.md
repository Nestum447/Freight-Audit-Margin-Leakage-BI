# Freight Audit & Margin Leakage BI (Auditoría de Fletes y Fugas de Margen)

Dashboard ejecutivo en **Glassmorphism Dark Mode** diseñado para la **auditoría preventiva de facturación de transporte, detección de sobrecostos frente a contratos y recuperación de margen logístico**.

---

## 🎯 Propósito del Proyecto (Caso de Uso)

En operaciones de distribución y finanzas logísticas, los recargos no autorizados (estadías, sobrepesos o tarifas fuera de contrato) erosionan silenciosamente el margen neto por envío. Esta herramienta automatiza:

* **Detección automática de Fuga de Margen ($):** Cruza el *Flete Pactado* contra el *Flete Facturado + Cargos Extra* por cada guía y cuantifica el monto total recuperable.
* **Análisis por Transportista y Causa Raíz:** Contrasta en tiempo real lo contratado vs. lo cobrado por operador logístico y desglosa el peso económico de cada motivo de desviación.
* **Flujo de Reclamo y Nota de Débito:** Permite escalar guías observadas a estado *En Reclamo (`⚑`)* y exportar en un clic el reporte `.csv` listo para gestionar notas de crédito con proveedores.

---

## 🛠️ Stack Tecnológico y Arquitectura

* **Backend:** PHP 8.2 con PDO, transacciones SQLite y exportación filtrada de hallazgos a CSV.
* **Base de Datos:** SQLite embebido con inicialización automática y 10 liquidaciones de flete de ejemplo precargadas.
* **Frontend:** Interfaz *Executive BI Glassmorphism* con banner de alerta de fuga, píldoras por transportista, cajón desplegable CSV y gráficos interactivos **Chart.js**.
* **Despliegue:** Contenedor Docker (`php:8.2-apache`) preparado para despliegue continuo en **Render**.

---

## 📂 Estructura del Repositorio

```text
├── Dockerfile                  # Contenedor Apache + PHP 8.2 + SQLite
├── index.php                   # Dashboard Freight Audit BI, alertas de fuga y Chart.js
├── acciones.php                # Carga CSV, altas manuales, escalamiento (⚑) y exportación
├── db.php                      # Conexión PDO SQLite y precarga de guías auditadas
├── ejemplo_auditoria_fletes.csv # Archivo CSV de prueba listo para importar
└── README.md                   # Documentación técnica, financiera y logística
```

---

## 🚀 Ejecución Local con Docker

```bash
docker build -t freight-audit-bi .
docker run -p 8080:80 freight-audit-bi
```
Abrir en el navegador: `http://localhost:8080`
