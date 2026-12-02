<?php
/**
 * index.php — Catálogo Interactivo de 50 Planos Arquitectónicos CCTV (100% Sin Base de Datos)
 */
declare(strict_types=1);
require_once __DIR__ . '/config/planos_blueprints.php';
$planos = obtenerDefinicionesPlanos();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Simulador CCTV Profesional — 50 Planos CAD, 200 Cámaras y Cotización PDF</title>
  <link rel="stylesheet" href="assets/css/workspace.css">
</head>
<body>
  <header class="landing-header">
    <div class="brand-wrap">
      <div class="brand-logo">📹</div>
      <div>
        <h1 class="brand-title">SIMULADOR CCTV PROFESIONAL — SOC / NOC</h1>
        <p class="brand-sub">Diseño Arquitectónico CAD · 200 Cámaras · Simulador DVR/NVR en Vivo · Evaluación Automática · Cotización PDF (Sin BD)</p>
      </div>
    </div>
    <div style="display:flex;gap:10px;align-items:center;">
      <span class="badge badge-green">● MODO 100% INTERACTIVO (SIN BD)</span>
      <a href="evaluacion.php" class="btn-secondary btn-sm">📄 Última Cotización / Reporte</a>
    </div>
  </header>

  <main class="landing-container">
    <!-- Barra de Identificación del Estudiante / Diseñador (guardada en navegador) -->
    <section class="soc-card student-bar">
      <div>
        <label class="field-label" for="inpEstudiante">Nombre del Estudiante / Diseñador / Cliente</label>
        <input type="text" id="inpEstudiante" class="soc-input" placeholder="Ej. Carlos Ramírez — Seguridad Electrónica">
      </div>
      <div>
        <label class="field-label" for="inpDocumento">Documento / NIT / Ficha</label>
        <input type="text" id="inpDocumento" class="soc-input" placeholder="Ej. 1020304050">
      </div>
      <div>
        <label class="field-label" for="inpEmpresa">Empresa / Institución (para Cotización PDF)</label>
        <input type="text" id="inpEmpresa" class="soc-input" placeholder="Ej. Soluciones CCTV S.A.S.">
      </div>
      <div>
        <button id="btnGuardarPerfil" class="btn-primary" style="width:100%;">💾 Guardar Datos</button>
      </div>
    </section>

    <!-- KPIs del Simulador -->
    <section class="kpi-strip">
      <div class="kpi-box">
        <span class="kpi-val">50</span>
        <span class="kpi-lbl">Planos Arquitectónicos CAD (5 categorías)</span>
      </div>
      <div class="kpi-box">
        <span class="kpi-val">200</span>
        <span class="kpi-lbl">Referencias Reales de Cámaras CCTV</span>
      </div>
      <div class="kpi-box">
        <span class="kpi-val">16 + 22</span>
        <span class="kpi-lbl">Grabadores DVR/NVR y Discos SATA/MicroSD</span>
      </div>
      <div class="kpi-box">
        <span class="kpi-val">360° FOV</span>
        <span class="kpi-lbl">Rotación Libre + Bloqueo Real por Muros</span>
      </div>
      <div class="kpi-box">
        <span class="kpi-val" style="color:#34d399;">PDF</span>
        <span class="kpi-lbl">Cotización Comercial + Plano Exportable</span>
      </div>
    </section>

    <!-- Filtros de Categoría y Buscador -->
    <section class="category-tabs">
      <button class="cat-tab active" data-cat="Todas">Todas (50)</button>
      <button class="cat-tab" data-cat="Residencial">🏠 Residencial (10)</button>
      <button class="cat-tab" data-cat="Comercial">🏪 Comercial y Retail (10)</button>
      <button class="cat-tab" data-cat="Industrial">🏭 Industrial y Logística (10)</button>
      <button class="cat-tab" data-cat="Corporativo">🏢 Corporativo y Educativo (10)</button>
      <button class="cat-tab" data-cat="Urbano">🚦 Infraestructura y Urbano (10)</button>
      <div style="margin-left:auto;min-width:250px;">
        <input type="search" id="inpBuscarPlano" class="soc-input" placeholder="🔍 Buscar plano por nombre o código...">
      </div>
    </section>

    <!-- Grilla de los 50 Planos Arquitectónicos -->
    <section id="planosGrid" class="planos-grid">
      <?php foreach ($planos as $p):
        $cod = htmlspecialchars($p['codigo']);
        $nom = htmlspecialchars($p['nombre']);
        $cat = htmlspecialchars($p['categoria']);
        $amb = htmlspecialchars($p['ambiente']);
        $mis = htmlspecialchars($p['requerimiento_mision']);
      ?>
      <article class="plano-card" data-cat="<?= $cat ?>" data-search="<?= strtolower($cod . ' ' . $nom . ' ' . $cat . ' ' . $amb) ?>">
        <div class="plano-thumb">
          <img src="assets/planos_svg/render.php?codigo=<?= urlencode($p['codigo']) ?>&tema=cad" alt="Plano <?= $nom ?>" loading="lazy">
          <span class="plano-code-tag"><?= $cod ?></span>
          <span class="plano-env-tag"><?= $amb ?></span>
        </div>
        <div class="plano-body">
          <h2 class="plano-title"><?= $nom ?></h2>
          <div class="plano-meta">
            <span>📐 <?= number_format((float)$p['ancho_metros'], 1) ?>m × <?= number_format((float)$p['alto_metros'], 1) ?>m</span>
            <span>💾 ≥<?= (int)$p['dias_retencion_min'] ?>d</span>
            <span class="badge badge-blue"><?= $cat ?></span>
          </div>
          <p class="plano-mission"><?= $mis ?></p>
          <div class="plano-actions">
            <span class="saved-indicator" data-plan-code="<?= $cod ?>" style="font-size:.73rem;color:#64748b;"></span>
            <a href="workspace.php?plano=<?= urlencode($p['codigo']) ?>" class="btn-primary btn-sm open-plan-link">Abrir Plano CAD →</a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </section>
  </main>

  <div id="toastContainer"></div>

  <script>
    (function () {
      const PROFILE_KEY = 'cctv_sim_profile_v1';
      const inpEst = document.getElementById('inpEstudiante');
      const inpDoc = document.getElementById('inpDocumento');
      const inpEmp = document.getElementById('inpEmpresa');

      // Cargar perfil guardado
      try {
        const saved = JSON.parse(localStorage.getItem(PROFILE_KEY) || '{}');
        if (saved.nombre) inpEst.value = saved.nombre;
        if (saved.documento) inpDoc.value = saved.documento;
        if (saved.empresa) inpEmp.value = saved.empresa;
      } catch (e) {}

      function saveProfile(silent = false) {
        const prof = {
          nombre: inpEst.value.trim() || 'Estudiante CCTV',
          documento: inpDoc.value.trim() || 'SIN-DOC',
          empresa: inpEmp.value.trim() || 'Ingeniería CCTV Profesional',
        };
        localStorage.setItem(PROFILE_KEY, JSON.stringify(prof));
        if (!silent) {
          const tc = document.getElementById('toastContainer');
          const d = document.createElement('div');
          d.className = 'toast ok';
          d.textContent = '✓ Datos del diseñador/cliente guardados para la cotización PDF.';
          tc.appendChild(d);
          setTimeout(() => d.remove(), 2600);
        }
      }

      document.getElementById('btnGuardarPerfil').addEventListener('click', () => saveProfile(false));
      document.querySelectorAll('.open-plan-link').forEach(a => a.addEventListener('click', () => saveProfile(true)));

      // Mostrar qué planos tienen avances guardados en localStorage
      document.querySelectorAll('.saved-indicator').forEach(el => {
        const cod = el.dataset.planCode;
        const raw = localStorage.getItem('cctv_project_' + cod);
        if (raw) {
          try {
            const st = JSON.parse(raw);
            const cams = (st.cameras || []).length;
            if (cams > 0) {
              el.innerHTML = `<span class="badge badge-green">✓ Guardado (${cams} cám.)</span>`;
            }
          } catch (e) {}
        }
      });

      // Filtros categoría y búsqueda
      let activeCat = 'Todas';
      const inpSearch = document.getElementById('inpBuscarPlano');
      const cards = Array.from(document.querySelectorAll('.plano-card'));

      function applyFilter() {
        const q = inpSearch.value.trim().toLowerCase();
        cards.forEach(card => {
          const okCat = (activeCat === 'Todas') || (card.dataset.cat === activeCat);
          const okQ = !q || card.dataset.search.includes(q);
          card.style.display = (okCat && okQ) ? '' : 'none';
        });
      }

      document.querySelectorAll('.cat-tab').forEach(btn => {
        btn.addEventListener('click', () => {
          activeCat = btn.dataset.cat;
          document.querySelectorAll('.cat-tab').forEach(b => b.classList.toggle('active', b === btn));
          applyFilter();
        });
      });
      inpSearch.addEventListener('input', applyFilter);
    })();
  </script>
</body>
</html>
