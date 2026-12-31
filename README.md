# Governance & Compliance Radar BI

Dashboard ejecutivo en **Glassmorphism Dark Mode** diseñado para el **seguimiento de auditoría interna, cumplimiento normativo (SOX, ISO-9001, ISO-27001, BASC) y control de planes de remediación**.

---

## 🎯 Propósito del Proyecto (Caso de Uso)

En áreas de **Auditoría Interna, Control Interno, Riesgos y Operaciones**, consolidar el avance de los planes de acción y detectar compromisos vencidos es crítico para los comités de dirección. Esta herramienta permite:

* **Monitorear el Índice de Cumplimiento y Vencimientos SLA:** Calcula automáticamente qué hallazgos superaron su fecha compromiso sin cierre (`⚠ Vencido`) y cuantifica los controles críticos pendientes.
* **Visualizar el avance por área auditada:** Gráfico de barras apiladas que contrasta hallazgos remediados vs. pendientes por departamento (*Finanzas, Logística, Compras, TI, Operaciones*) y dona global de estados.
* **Gestionar cierres en un clic y exportar minutas:** Incluye cierre rápido (`✔`) directamente desde la tabla, importación masiva desde `.csv` y exportación de minuta ejecutiva para comités.

---

## 🛠️ Stack Tecnológico y Arquitectura

* **Backend:** PHP 8.2 con PDO, cálculo automático de vencimientos con `DateTime` y consultas preparadas.
* **Base de Datos:** SQLite embebido con inicialización automática y 10 hallazgos normativos de ejemplo precargados.
* **Frontend:** Interfaz *Executive BI Glassmorphism* con píldoras de área, alerta rápida de vencidos y gráficos interactivos **Chart.js**.
* **Despliegue:** Contenedor Docker (`php:8.2-apache`) listo para despliegue continuo en **Render**.

---

## 📂 Estructura del Repositorio

```text
├── Dockerfile             # Contenedor Apache + PHP 8.2 + SQLite
├── index.php              # Radar Governance & Compliance BI, KPIs y gráficos
├── acciones.php           # Carga CSV, altas manuales, cierre rápido (✔) y exportación
├── db.php                 # Conexión PDO SQLite y precarga de 10 hallazgos normativos
├── ejemplo_compliance.csv # Archivo CSV de prueba listo para importar
└── README.md              # Documentación técnica y funcional
```

---

## 🚀 Ejecución Local con Docker

```bash
docker build -t governance-compliance-bi .
docker run -p 8080:80 governance-compliance-bi
```
Abrir en el navegador: `http://localhost:8080`
