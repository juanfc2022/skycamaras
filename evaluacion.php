<?php
/**
 * evaluacion.php — Reporte Técnico de Evaluación (0–100 pts) + Cotización Comercial PDF Imprimible
 * 100% Interactivo Sin Base de Datos (lee el montaje actual desde localStorage).
 */
declare(strict_types=1);
require_once __DIR__ . '/config/planos_blueprints.php';

$codigoParam = $_GET['plano'] ?? '';
$todosPlanos = [];
foreach (obtenerDefinicionesPlanos() as $p) {
    $todosPlanos[$p['codigo']] = construirGeometriaPlano($p['codigo']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Evaluación Técnica y Cotización Comercial PDF — Simulador CCTV</title>
  <link rel="stylesheet" href="assets/css/workspace.css?v=<?= @filemtime(__DIR__ . '/assets/css/workspace.css') ?: time() ?>">
  <style>
    .quote-table-wrap { overflow-x: auto; margin-top: 12px; }
    .quote-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
    .quote-table th, .quote-table td { padding: 9px 10px; border-bottom: 1px solid var(--border); text-align: left; }
    .quote-table th { background: #0b1220; color: #94a3b8; font-size: 0.74rem; text-transform: uppercase; }
    .plan-preview-box { background: #ffffff; border-radius: 8px; padding: 8px; border: 1px solid var(--border); margin-bottom: 20px; }
    .plan-preview-box img { width: 100%; max-height: 460px; object-fit: contain; display: block; }
    @media print {
      .quote-table th { background: #0f172a !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .progress-fill { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
  </style>
</head>
<body>
  <header class="landing-header no-print">
    <div class="brand-wrap">
      <div class="brand-logo">📊</div>
      <div>
        <h1 class="brand-title">EVALUACIÓN TÉCNICA Y COTIZACIÓN COMERCIAL CCTV</h1>
        <p class="brand-sub">Reporte ponderado (6 criterios · 0–100 pts) + Presupuesto de equipos, cableado y servicios exportable a PDF</p>
      </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <a id="lnkBackWs" href="workspace.php" class="btn-secondary btn-sm">← Volver al Plano CAD</a>
      <a href="index.php" class="btn-secondary btn-sm">🏠 50 Planos</a>
      <select id="evalMoneda" class="soc-select" style="width:120px;">
        <option value="USD">USD $</option>
        <option value="COP">COP $</option>
      </select>
      <button id="btnEvalDownloadPdf" class="btn-success btn-sm">⬇ Descargar PDF</button>
      <button onclick="window.print()" class="btn-primary btn-sm">🖨 Imprimir / Guardar PDF</button>
    </div>
  </header>

  <main class="eval-container" id="evalRoot">
    <!-- Hero Calificación -->
    <section class="soc-card eval-hero">
      <div class="score-ring" id="scoreRing" style="--pct:0;--ring-color:#10b981;">
        <div class="score-ring-inner">
          <div class="score-big" id="evalTotalScore">0</div>
          <div style="font-size:.75rem;color:#94a3b8;">DE 100 PTS</div>
        </div>
      </div>
      <div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:6px;">
          <span id="evalEstadoBadge" class="badge badge-blue">EVALUANDO</span>
          <span id="evalPlanoBadge" class="badge badge-slate">PLANO</span>
        </div>
        <h2 id="evalTitle" style="margin:0 0 8px;font-size:1.35rem;">Reporte de Montaje CCTV</h2>
        <div id="evalMetaInfo" style="color:#94a3b8;font-size:.86rem;line-height:1.55;"></div>
      </div>
    </section>

    <!-- Imagen del plano diseñado -->
    <section class="soc-card" style="padding:18px;margin-bottom:20px;">
      <h3 style="margin:0 0 10px;font-size:1rem;color:#38bdf8;">1. Distribución Arquitectónica del Sistema CCTV</h3>
      <div class="plan-preview-box">
        <img id="evalPlanImg" alt="Plano diseñado">
      </div>
    </section>

    <!-- Cotización Comercial Detallada -->
    <section class="soc-card" style="padding:18px;margin-bottom:20px;">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <h3 style="margin:0;font-size:1rem;color:#34d399;">2. Cotización Comercial de Equipos, Almacenamiento, Cableado e Instalación</h3>
        <span id="evalQuoteBadge" class="badge badge-green">TOTAL: $0.00</span>
      </div>
      <div class="quote-table-wrap">
        <table class="quote-table">
          <thead>
            <tr>
              <th>#</th><th>Categoría</th><th>Referencia / Descripción</th><th>Cant.</th><th>Vr. Unitario</th><th>Subtotal</th>
            </tr>
          </thead>
          <tbody id="evalQuoteBody"></tbody>
        </table>
      </div>
      <div id="evalQuoteTotals" style="margin-top:14px;display:flex;justify-content:flex-end;gap:24px;font-family:monospace;font-size:.95rem;"></div>
    </section>

    <!-- Desglose de los 6 Criterios Técnicos -->
    <section>
      <h3 style="margin:0 0 12px;font-size:1rem;color:#38bdf8;">3. Desglose de Evaluación Técnica Automática (6 Criterios)</h3>
      <div id="evalCriteriosList"></div>
    </section>
  </main>

  <script>
    window.EVAL_BOOT = {
      codigoParam: <?= json_encode($codigoParam) ?>,
      planosMap: <?= json_encode($todosPlanos, JSON_UNESCAPED_UNICODE) ?>
    };
  </script>
  <script src="assets/js/validador.js?v=<?= @filemtime(__DIR__ . '/assets/js/validador.js') ?: time() ?>"></script>
  <script src="assets/js/cotizacion_pdf.js?v=<?= @filemtime(__DIR__ . '/assets/js/cotizacion_pdf.js') ?: time() ?>"></script>
  <script>
    (function () {
      'use strict';
      const { codigoParam, planosMap } = window.EVAL_BOOT;
      const codigo = codigoParam || localStorage.getItem('cctv_last_plan_code') || 'RES-02';
      const plano = planosMap[codigo] || planosMap['RES-02'];
      document.getElementById('lnkBackWs').href = 'workspace.php?plano=' + encodeURIComponent(plano.codigo);

      let state = {
        plano_codigo: plano.codigo,
        estudiante_nombre: 'Estudiante CCTV',
        documento_id: 'SIN-DOC',
        empresa: 'Ingeniería CCTV Profesional',
        cameras: [], devices: [], cables: [],
        nvrConfig: { channels: [], bays: [], raid: 'JBOD', overwrite: true },
      };
      try {
        const raw = localStorage.getItem('cctv_project_' + plano.codigo);
        if (raw) state = { ...state, ...JSON.parse(raw) };
      } catch (e) {}

      const snap = sessionStorage.getItem('cctv_last_snapshot_' + plano.codigo);
      document.getElementById('evalPlanImg').src = snap || (`assets/planos_svg/render.php?codigo=${encodeURIComponent(plano.codigo)}&tema=cad`);

      const ev = window.CCTVValidador.evaluar(state, plano);

      // Render Hero
      const ringCol = ev.puntaje_total >= 85 ? '#10b981' : (ev.puntaje_total >= 70 ? '#38bdf8' : '#f59e0b');
      const ring = document.getElementById('scoreRing');
      ring.style.setProperty('--pct', ev.puntaje_total);
      ring.style.setProperty('--ring-color', ringCol);
      document.getElementById('evalTotalScore').textContent = ev.puntaje_total;
      document.getElementById('evalTotalScore').style.color = ringCol;

      const badgeEst = document.getElementById('evalEstadoBadge');
      badgeEst.textContent = ev.estado;
      badgeEst.className = 'badge ' + (ev.puntaje_total >= 70 ? 'badge-green' : 'badge-amber');
      document.getElementById('evalPlanoBadge').textContent = `${plano.codigo} · ${plano.categoria} (${plano.ambiente})`;
      document.getElementById('evalTitle').textContent = `${plano.nombre} — Cotización y Evaluación Técnica`;
      document.getElementById('evalMetaInfo').innerHTML = `
        <strong>Cliente / Estudiante:</strong> ${state.estudiante_nombre} (${state.documento_id}) &nbsp;|&nbsp;
        <strong>Fecha:</strong> ${new Date().toLocaleDateString('es-CO')}<br>
        <strong>Cobertura Crítica:</strong> ${ev.cubiertos}/${ev.total_cp} (${ev.cobertura_pct}%) &nbsp;|&nbsp;
        <strong>Retención Estimada:</strong> ${ev.retencion.diasContinuo} días continuos (Req: ≥${plano.dias_retencion_min}d) &nbsp;|&nbsp;
        <strong>Ancho de Banda:</strong> ${ev.retencion.totalMbps} Mbps
      `;

      // Render Criterios
      document.getElementById('evalCriteriosList').innerHTML = ev.criterios.map(c => {
        const pct = c.peso > 0 ? Math.round((c.puntaje / c.peso) * 100) : 0;
        return `
          <div class="soc-card criterio-card">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <strong>${c.nombre} (Peso: ${c.peso}%)</strong>
              <span class="badge ${pct >= 75 ? 'badge-green' : (pct >= 45 ? 'badge-amber' : 'badge-red')}">${c.puntaje} / ${c.peso} pts</span>
            </div>
            <div class="progress-bar"><div class="progress-fill" style="width:${pct}%"></div></div>
            <ul style="margin:6px 0 0 18px;padding:0;color:#cbd5e1;font-size:.83rem;line-height:1.5;">
              ${c.hallazgos.map(h => `<li>${h}</li>`).join('')}
            </ul>
          </div>
        `;
      }).join('');

      // Render Cotización
      function renderCotizacion() {
        const moneda = document.getElementById('evalMoneda').value;
        const cot = window.CCTVValidador.calcularCotizacion(state, plano, { moneda, trm: 4200, ivaPct: 19, incluirManoObra: true });
        const fmt = v => window.CCTVValidador.formatMoney(v, moneda);

        document.getElementById('evalQuoteBadge').textContent = 'TOTAL: ' + fmt(cot.total);
        const tbody = document.getElementById('evalQuoteBody');
        if (cot.filas.length === 0) {
          tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#64748b;padding:20px;">Aún no hay equipos instalados en este plano.</td></tr>';
        } else {
          tbody.innerHTML = cot.filas.map((f, i) => `
            <tr>
              <td>${i + 1}</td>
              <td><span class="badge badge-blue">${f.categoria}</span></td>
              <td>${f.descripcion}</td>
              <td style="font-family:monospace;">${f.cantidad} ${f.unidad}</td>
              <td style="font-family:monospace;">${fmt(f.precioUnit)}</td>
              <td style="font-family:monospace;font-weight:700;color:#38bdf8;">${fmt(f.subtotal)}</td>
            </tr>
          `).join('');
        }
        document.getElementById('evalQuoteTotals').innerHTML = `
          <div>Subtotal: <strong>${fmt(cot.subtotal)}</strong></div>
          <div>IVA (19%): <strong>${fmt(cot.iva)}</strong></div>
          <div style="color:#34d399;font-size:1.1rem;">TOTAL: <strong>${fmt(cot.total)}</strong></div>
        `;
        return cot;
      }

      let currentCot = renderCotizacion();
      document.getElementById('evalMoneda').addEventListener('change', () => { currentCot = renderCotizacion(); });

      document.getElementById('btnEvalDownloadPdf').addEventListener('click', async () => {
        await window.CotizacionPDF.generarYDescargar({
          state,
          plano,
          evaluacion: ev,
          cotizacion: currentCot,
          snapshotJpeg: snap || null,
        });
      });
    })();
  </script>
</body>
</html>
