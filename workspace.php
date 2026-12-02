<?php
/**
 * workspace.php — Lienzo CAD Interactivo CCTV + Catálogo 200 Cámaras + DVR/NVR OS + Cotización PDF
 * 100% Interactivo Sin Base de Datos (usa datos embebidos desde PHP y localStorage).
 */
declare(strict_types=1);
require_once __DIR__ . '/config/planos_blueprints.php';
require_once __DIR__ . '/config/catalogo_seed.php';

$codigoPlano = $_GET['plano'] ?? 'RES-02';
$plano = construirGeometriaPlano($codigoPlano);
if (!$plano) {
    $plano = construirGeometriaPlano('RES-02');
}
$camaras         = obtenerCatalogoCamarasSeed();
$grabadores      = obtenerCatalogoGrabadoresSeed();
$almacenamientos = obtenerCatalogoAlmacenamientosSeed();
$marcas = array_values(array_unique(array_column($camaras, 'marca')));
sort($marcas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($plano['codigo'] . ' — ' . $plano['nombre']) ?> | Simulador CCTV CAD</title>
  <link rel="stylesheet" href="assets/css/workspace.css?v=<?= @filemtime(__DIR__ . '/assets/css/workspace.css') ?: time() ?>">
  <link rel="stylesheet" href="assets/css/os_grabador.css?v=<?= @filemtime(__DIR__ . '/assets/css/os_grabador.css') ?: time() ?>">
</head>
<body class="ws-body">

  <!-- BARRA SUPERIOR DEL WORKSPACE -->
  <header class="ws-topbar">
    <div class="ws-topbar-left">
      <a href="index.php" class="btn-secondary btn-sm">← 50 Planos</a>
      <div class="ws-plan-pill">
        <code><?= htmlspecialchars($plano['codigo']) ?></code>
        <strong><?= htmlspecialchars($plano['nombre']) ?></strong>
        <span class="badge badge-slate"><?= htmlspecialchars($plano['ambiente']) ?> · <?= $plano['ancho_metros'] ?>×<?= $plano['alto_metros'] ?>m</span>
      </div>
    </div>

    <div class="ws-topbar-center">
      <div id="liveScorePill" class="live-score-pill low">
        <span>NOTA: <strong id="topScoreVal">0</strong>/100</span>
        <span style="opacity:.4">|</span>
        <span>COBERTURA: <strong id="topCovVal">0%</strong></span>
      </div>
      <button id="btnOpenNvrTop" class="btn-primary btn-sm">🖥 Abrir DVR/NVR OS</button>
    </div>

    <div class="ws-topbar-right">
      <button id="btnQuickSave" class="btn-secondary btn-sm" title="Guardar avance en navegador">💾 Guardar</button>
      <button id="btnOpenQuoteModal" class="btn-success btn-sm">📄 Cotización PDF</button>
      <a href="evaluacion.php?plano=<?= urlencode($plano['codigo']) ?>" id="btnGoEval" class="btn-warning btn-sm">📊 Evaluación</a>
    </div>
  </header>

  <!-- CUERPO 3 COLUMNAS -->
  <div class="ws-main">
    <!-- PANEL IZQUIERDO: CATÁLOGO 200 CÁMARAS, EQUIPOS Y CABLEADO -->
    <aside class="ws-left">
      <div class="panel-tabs">
        <button class="panel-tab active" data-ltab="camaras">📷 Cámaras (200)</button>
        <button class="panel-tab" data-ltab="equipos">🖥 Equipos</button>
        <button class="panel-tab" data-ltab="cables">🔌 Cables</button>
      </div>

      <!-- TAB CÁMARAS -->
      <div id="ltab-camaras" style="display:flex;flex-direction:column;flex:1;min-height:0;">
        <div class="catalog-filters">
          <input type="search" id="fltCamSearch" class="soc-input" placeholder="🔍 Buscar referencia, lente, marca...">
          <div class="filter-row">
            <select id="fltCamMarca" class="soc-select">
              <option value="">Todas las marcas</option>
              <?php foreach ($marcas as $m): ?>
                <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
              <?php endforeach; ?>
            </select>
            <select id="fltCamTec" class="soc-select">
              <option value="">Toda tecnología</option>
              <option value="IP_PoE">IP PoE</option>
              <option value="Analogica_HD">Analógica HD</option>
              <option value="WiFi">Wi-Fi</option>
              <option value="PTZ">PTZ Velocidad</option>
              <option value="Termica">Térmica</option>
              <option value="LPR">LPR Placas</option>
            </select>
          </div>
          <div class="filter-row">
            <select id="fltCamForma" class="soc-select">
              <option value="">Factor de forma</option>
              <option value="Bullet">Bala (Bullet)</option>
              <option value="Domo">Domo</option>
              <option value="Turret">Torret (Turret)</option>
              <option value="PTZ">PTZ</option>
              <option value="Fisheye">Fisheye 360°</option>
              <option value="Cubo">Cubo</option>
            </select>
            <select id="fltCamIp" class="soc-select">
              <option value="">Interior / Exterior</option>
              <option value="EXT">Exterior (IP66/IP67)</option>
              <option value="INT">Interior (IP20)</option>
            </select>
          </div>
          <div class="catalog-count">
            <span id="camCountLbl">200 cámaras</span>
            <span style="color:#38bdf8;">Arrastre o haga clic para ubicar</span>
          </div>
        </div>
        <div id="camCatalogList" class="catalog-list"></div>
      </div>

      <!-- TAB EQUIPOS (GRABADORES + SWITCH PoE + FUENTE 12V + RACK) -->
      <div id="ltab-equipos" style="display:none;flex-direction:column;flex:1;min-height:0;">
        <div class="catalog-filters">
          <strong style="font-size:.76rem;color:#38bdf8;text-transform:uppercase;">Infraestructura Eléctrica y Red</strong>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;">
            <button class="btn-secondary btn-sm" data-add-infra="switch_poe">+ Switch PoE (120W)</button>
            <button class="btn-secondary btn-sm" data-add-infra="fuente_12v">+ Fuente 12V DC</button>
            <button class="btn-secondary btn-sm" data-add-infra="rack" style="grid-column:1/3;">+ Rack Mural 6U</button>
          </div>
          <strong style="font-size:.76rem;color:#38bdf8;text-transform:uppercase;margin-top:4px;">Grabadores DVR / XVR / NVR (16 refs)</strong>
        </div>
        <div id="recCatalogList" class="catalog-list"></div>
      </div>

      <!-- TAB CABLEADO -->
      <div id="ltab-cables" style="display:none;flex-direction:column;flex:1;min-height:0;">
        <div class="catalog-filters">
          <label class="field-label">Tipo de Cable a Trazar</label>
          <select id="selCableType" class="soc-select">
            <option value="UTP_Cat6">UTP Cat6 PoE (Máx 100m · $0.85/m)</option>
            <option value="UTP_Cat5e">UTP Cat5e PoE (Máx 100m · $0.62/m)</option>
            <option value="Coaxial_RG59">Coaxial RG59 + Siamesa (Máx 300m · $0.78/m)</option>
            <option value="Fibra_Optica">Fibra Óptica Monomodo (Sin límite · $2.40/m)</option>
          </select>
          <button id="btnStartCableTool" class="btn-primary btn-sm">🔌 Activar Herramienta de Cableado</button>
          <small style="color:#94a3b8;font-size:.73rem;line-height:1.35;">
            Clic en una Cámara → clic en esquinas del muro (opcional) → clic en el Grabador o Switch PoE.
          </small>
        </div>
        <div id="laidCablesList" class="catalog-list"></div>
      </div>
    </aside>

    <!-- CENTRO: HERRAMIENTAS CAD Y PLANO ARQUITECTÓNICO INTERACTIVO -->
    <main class="ws-center">
      <div class="cad-toolbar">
        <div class="tool-group">
          <button id="toolSelect" class="tool-btn active" title="Seleccionar, mover y rotar cámaras">🖱 Seleccionar / Rotar</button>
          <button id="toolCable" class="tool-btn" title="Trazar cableado estructurado">🔌 Trazar Cable</button>
        </div>
        <div class="tool-group">
          <button id="btnZoomIn" class="tool-btn" title="Acercar">＋</button>
          <button id="btnZoomOut" class="tool-btn" title="Alejar">－</button>
          <button id="btnFit" class="tool-btn" title="Ajustar plano a pantalla">⊡ Ajustar</button>
        </div>
        <div class="tool-group">
          <button id="btnToggleTheme" class="tool-btn" title="Alternar papel CAD blanco / blueprint oscuro">📐 Papel CAD</button>
          <button id="btnToggleCones" class="tool-btn active">👁 Conos FOV</button>
          <button id="btnToggleCritical" class="tool-btn active">🎯 Puntos Críticos</button>
        </div>
        <div class="tool-group">
          <button id="btnClearAll" class="tool-btn" style="color:#fca5a5;">🗑 Limpiar Plano</button>
        </div>
      </div>

      <div class="cad-stage-wrap">
        <div id="cadViewport">
          <div id="cadTransformLayer">
            <img id="planoBgImg" alt="Plano arquitectónico CAD">
            <svg id="cadOverlaySvg" viewBox="0 0 1000 680"></svg>
          </div>
        </div>

        <div class="cad-hud-bottom">
          <div class="hud-box">
            <span>Cursor: <strong id="hudCoords">0.0m , 0.0m</strong></span>
            <span>Escala: <strong>1m = <?= $plano['escala_px_metro'] ?>px</strong></span>
            <span>Cámaras: <strong id="hudCamCount">0</strong></span>
            <span>Cableado: <strong id="hudCableM">0.0 m</strong></span>
          </div>
          <div class="hud-box" style="border-color:rgba(16,185,129,.45);">
            <span>Cotización Est.: <strong id="hudQuoteTotal" style="color:#34d399;">USD $0.00</strong></span>
            <span style="font-size:.7rem;color:#94a3b8;">Tip: arrastre el punto ↻ o use Q/E para rotar visión</span>
          </div>
        </div>
      </div>
    </main>

    <!-- PANEL DERECHO: INSPECTOR + PUNTOS CRÍTICOS + ALERTAS TÉCNICAS -->
    <aside class="ws-right">
      <!-- Misión pedagógica -->
      <div class="inspector-section" style="background:#0c1424;">
        <div class="inspector-title">
          <span>📋 Requerimiento del Escenario</span>
          <span class="badge badge-blue">≥<?= (int)$plano['dias_retencion_min'] ?>d</span>
        </div>
        <p style="margin:0;font-size:.77rem;color:#cbd5e1;line-height:1.45;">
          <?= htmlspecialchars($plano['requerimiento_mision']) ?>
        </p>
      </div>

      <!-- Inspector del objeto seleccionado -->
      <div class="inspector-section" id="inspectorPanel">
        <div class="inspector-title"><span>⚙ Inspector de Propiedades</span></div>
        <div style="color:#64748b;font-size:.8rem;line-height:1.5;">
          Seleccione una cámara o equipo en el plano para ajustar su <strong>rotación (0–360°)</strong>, <strong>lente FOV</strong>, <strong>cableado automático</strong> o eliminarla individualmente.
        </div>
      </div>

      <!-- Lista individual de cámaras instaladas -->
      <div class="inspector-section">
        <div class="inspector-title">
          <span>📷 Cámaras en el Plano</span>
          <span id="installedCamsBadge" class="badge badge-blue">0</span>
        </div>
        <div id="installedCamsList" class="cp-status-list"></div>
      </div>

      <!-- Cobertura de Puntos Críticos en Tiempo Real -->
      <div class="inspector-section">
        <div class="inspector-title">
          <span>🎯 Evaluación de Cobertura</span>
          <span id="cpRatioBadge" class="badge badge-red">0/0</span>
        </div>
        <div id="cpStatusList" class="cp-status-list"></div>
      </div>

      <!-- Diagnóstico y Alertas Técnicas en Tiempo Real -->
      <div class="inspector-section" style="border-bottom:none;">
        <div class="inspector-title">
          <span>⚡ Diagnóstico Técnico</span>
          <span id="poeHudBadge" class="badge badge-slate">PoE 0W</span>
        </div>
        <div id="diagAlertList" class="alert-list"></div>
      </div>
    </aside>
  </div>

  <!-- =========================================================================
       MODAL PANTALLA COMPLETA: SISTEMA OPERATIVO EMBEBIDO DVR / XVR / NVR
       ========================================================================= -->
  <div id="nvrOsModal" class="nvr-modal-backdrop">
    <div class="nvr-os-shell">
      <div class="nvr-topbar">
        <div class="nvr-brand">
          <span class="nvr-led"></span>
          <strong style="color:#fff;font-size:.9rem;">CCTV-OS v5.2</strong>
          <span id="nvrModelTitle" style="color:#38bdf8;font-size:.8rem;">NVR</span>
        </div>
        <nav class="nvr-nav">
          <button class="nvr-nav-btn active" data-tab="live">📺 Vista en Vivo</button>
          <button class="nvr-nav-btn" data-tab="cameras">🌐 Gestión Cámaras</button>
          <button class="nvr-nav-btn" data-tab="storage">💾 Almacenamiento / S.M.A.R.T.</button>
          <button class="nvr-nav-btn" data-tab="network">🌍 Red / P2P & QR</button>
          <button class="nvr-nav-btn" data-tab="analytics">🎯 Eventos / IA</button>
          <button class="nvr-nav-btn" data-tab="playback">⏪ Reproducción 24h</button>
        </nav>
        <div class="nvr-clock">
          <span id="nvrSystemClock">--:--:--</span>
          <button id="btnCloseNvrOs" class="btn-danger btn-sm">✕ Cerrar OS</button>
        </div>
      </div>

      <div class="nvr-body">
        <!-- TAB 1: LIVE VIEW -->
        <div id="nvrTab-live" class="nvr-tab-pane active">
          <div class="live-layout">
            <div class="live-stage">
              <div class="live-controls-bar">
                <div class="grid-selector">
                  <button class="grid-btn" data-grid="1x1">1×1</button>
                  <button class="grid-btn active" data-grid="2x2">2×2</button>
                  <button class="grid-btn" data-grid="3x3">3×3</button>
                  <button class="grid-btn" data-grid="4x4">4×4</button>
                  <button class="grid-btn" data-grid="1p5">1+5</button>
                  <button class="grid-btn" data-grid="1p7">1+7</button>
                </div>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                  <input type="file" id="inpLoadVideosMp4" accept="video/mp4,video/webm" multiple style="display:none;">
                  <button id="btnLoadVideosMp4" class="btn-secondary btn-sm" title="Cargar videos reales .mp4 / .webm locales para reproducir en las cámaras">📁 Cargar .MP4</button>
                  <button id="btnAutoConnectAll" class="btn-primary btn-sm" title="Conectar cableado, energía 12V/PoE, canales y disco duro en 1 clic">⚡ Auto-Conectar Todo</button>
                  <button id="btnToggleStrictMode" class="btn-success btn-sm" title="Alternar entre todas las cámaras activas en vivo o validación estricta">🎥 Todas en Vivo</button>
                  <button id="btnToggleDayNight" class="btn-secondary btn-sm">☀ Modo Día</button>
                </div>
              </div>
              <div id="nvrVideoMatrix" class="video-matrix g-2x2"></div>
            </div>
            <aside class="live-sidebar">
              <div class="nvr-section-box" style="padding:10px;">
                <div style="font-size:.73rem;font-weight:800;color:#94a3b8;margin-bottom:6px;">CÁMARA SELECCIONADA</div>
                <div id="liveSelectedCamInfo"></div>
              </div>
              <div class="nvr-section-box" style="padding:10px;">
                <div style="font-size:.73rem;font-weight:800;color:#94a3b8;margin-bottom:6px;">CONTROL PTZ EN VIVO</div>
                <div class="ptz-pad">
                  <div></div><button class="ptz-btn" data-ptz="up">▲</button><div></div>
                  <button class="ptz-btn" data-ptz="left">◀</button>
                  <button class="ptz-btn" data-ptz="home" title="Centrar">●</button>
                  <button class="ptz-btn" data-ptz="right">▶</button>
                  <div></div><button class="ptz-btn" data-ptz="down">▼</button><div></div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:8px;">
                  <button class="ptz-btn" data-ptz="zoom_in" style="font-size:.8rem;">Zoom ＋</button>
                  <button class="ptz-btn" data-ptz="zoom_out" style="font-size:.8rem;">Zoom －</button>
                </div>
                <small style="display:block;color:#64748b;font-size:.7rem;margin-top:8px;text-align:center;">PTZ óptico en domos PTZ · ePTZ digital en cámaras fijas</small>
              </div>
            </aside>
          </div>
        </div>

        <!-- TAB 2: GESTIÓN DE CÁMARAS -->
        <div id="nvrTab-cameras" class="nvr-tab-pane">
          <div class="nvr-scroll-pane">
            <div class="nvr-section-box">
              <div class="nvr-section-header">
                <h3>🌐 Descubrimiento LAN (192.168.1.x) y Canales Analógicos BNC</h3>
                <div style="display:flex;gap:8px;">
                  <button id="btnScanLan" class="btn-secondary btn-sm">🔍 Escanear Red Local</button>
                  <button id="btnAddAllCams" class="btn-success btn-sm">⚡ Agregar y Direccionar Todas</button>
                </div>
              </div>
              <div class="bw-meter" style="margin-bottom:12px;">
                <span style="font-size:.78rem;color:#94a3b8;">Ancho de Banda Entrante NVR:</span>
                <div class="bw-bar-track"><div id="nvrBwBarFill" class="bw-bar-fill" style="width:0%"></div></div>
                <span id="nvrBwText" style="font-family:monospace;font-size:.82rem;">0 / 0 Mbps</span>
              </div>
              <div style="overflow-x:auto;">
                <table class="nvr-table">
                  <thead>
                    <tr>
                      <th>Canal</th><th>Cámara / Modelo</th><th>Tecnología</th><th>Dirección IP / BNC</th>
                      <th>Protocolo</th><th>FPS</th><th>Bitrate</th><th>Estado Enlace</th><th>Acción</th>
                    </tr>
                  </thead>
                  <tbody id="nvrCamerasTableBody"></tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <!-- TAB 3: ALMACENAMIENTO -->
        <div id="nvrTab-storage" class="nvr-tab-pane">
          <div class="nvr-scroll-pane">
            <div class="nvr-section-box">
              <div class="nvr-section-header">
                <h3>💾 Bahías Físicas SATA y Arreglo RAID</h3>
                <div style="display:flex;gap:10px;align-items:center;">
                  <label style="font-size:.78rem;color:#94a3b8;">Modo RAID:</label>
                  <select id="nvrRaidSelect" class="soc-select" style="width:150px;">
                    <option value="JBOD">Sin RAID (JBOD)</option>
                    <option value="RAID0">RAID 0 (Striping)</option>
                    <option value="RAID1">RAID 1 (Espejo)</option>
                    <option value="RAID5">RAID 5 (Paridad)</option>
                  </select>
                  <label style="font-size:.78rem;color:#94a3b8;">Disco lleno:</label>
                  <select id="nvrOverwriteSelect" class="soc-select" style="width:170px;">
                    <option value="overwrite">Sobrescribir (Overwrite)</option>
                    <option value="stop">Detener grabación</option>
                  </select>
                </div>
              </div>
              <div id="nvrSataBaysGrid" class="sata-grid"></div>
            </div>

            <div class="nvr-section-box">
              <div class="nvr-section-header">
                <h3>🧮 Calculadora de Retención en Vivo</h3>
                <code style="font-size:.75rem;color:#94a3b8;">GB/día = (Bitrate_kbps × 86400) / (8 × 1024 × 1024)</code>
              </div>
              <div id="nvrRetentionKpis" class="retention-grid"></div>
            </div>
          </div>
        </div>

        <!-- TAB 4: EVENTOS Y ANALÍTICA -->
        <div id="nvrTab-analytics" class="nvr-tab-pane">
          <div class="analytics-layout">
            <div class="motion-canvas-wrap">
              <canvas id="analyticsVideoCanvas" width="720" height="405"></canvas>
              <div id="motionGridOverlay"></div>
            </div>
            <div class="nvr-section-box" style="display:flex;flex-direction:column;gap:10px;overflow-y:auto;">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                <h3 style="margin:0;font-size:.94rem;color:#38bdf8;">🎯 Movimiento y Grabación</h3>
                <span id="analyticsModeBadge" class="badge badge-blue">24/7</span>
              </div>
              <div>
                <label class="field-label">Canal a Configurar (Individual)</label>
                <select id="analyticsCamSelect" class="soc-select"></select>
              </div>
              <div style="background:#0b1220;border:1px solid #24334a;border-radius:7px;padding:9px;display:flex;flex-direction:column;gap:8px;">
                <label style="display:flex;align-items:center;justify-content:space-between;font-size:.82rem;font-weight:700;cursor:pointer;">
                  <span>🏃 Activación por Movimiento</span>
                  <input type="checkbox" id="chkMotionEnabled" checked style="width:17px;height:17px;accent-color:#10b981;">
                </label>
                <div>
                  <label class="field-label">Modo de Grabación del Canal</label>
                  <select id="selRecordingMode" class="soc-select">
                    <option value="continuo">● Continua 24/7 (Graba siempre)</option>
                    <option value="movimiento">🏃 Solo por Movimiento (Ahorra 55% HDD)</option>
                    <option value="desactivado">⏹ Desactivada (Solo Vista en Vivo)</option>
                  </select>
                </div>
                <div>
                  <label class="field-label">Sensibilidad de Movimiento: <strong id="lblMotionSens" style="color:#38bdf8;">70%</strong></label>
                  <input type="range" id="rngMotionSens" min="10" max="100" step="5" value="70" style="width:100%;accent-color:#38bdf8;">
                </div>
                <label style="display:flex;align-items:center;gap:8px;font-size:.8rem;cursor:pointer;">
                  <input type="checkbox" id="chkLineCrossing"> Activar Cruce de Línea / Intrusión (IA)
                </label>
              </div>
              <div id="motionZoneBlock" style="border-top:1px solid #263449;padding-top:9px;">
                <div style="font-size:.76rem;color:#cbd5e1;margin-bottom:5px;">
                  Pinte sobre el video las celdas rojas donde se activará la detección:
                </div>
                <div id="motionCellsCount" style="font-family:monospace;font-size:.8rem;color:#f87171;margin-bottom:7px;">0 / 216 celdas activas</div>
                <div style="display:flex;gap:8px;">
                  <button id="btnMotionFillAll" class="btn-danger btn-sm" style="flex:1;">Pintar Todo</button>
                  <button id="btnMotionClear" class="btn-secondary btn-sm" style="flex:1;">Limpiar</button>
                </div>
                <button id="btnApplyMotionAll" class="btn-secondary btn-sm" style="width:100%;margin-top:7px;">Aplicar este modo a todas las cámaras</button>
              </div>
            </div>
          </div>
        </div>

        <!-- TAB 5: REPRODUCCIÓN 24H -->
        <div id="nvrTab-playback" class="nvr-tab-pane">
          <div class="playback-layout">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
              <div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;">
                <label style="font-size:.76rem;color:#94a3b8;">Canal:</label>
                <select id="playbackCamSelect" class="soc-select" style="width:205px;"></select>
                <label style="font-size:.76rem;color:#94a3b8;">Fecha:</label>
                <input type="date" id="playbackDateInput" class="soc-input" style="width:142px;padding:5px 8px;">
                <label style="font-size:.76rem;color:#94a3b8;">Hora:</label>
                <input type="time" id="playbackTimeInput" class="soc-input" value="13:35" style="width:105px;padding:5px 8px;">
                <select id="playbackEventFilter" class="soc-select" style="width:130px;padding:5px 8px;">
                  <option value="all">Todos los eventos</option>
                  <option value="cont">Solo Continuo</option>
                  <option value="mot">Solo Movimiento</option>
                  <option value="alarm">Solo Alarma IA</option>
                </select>
                <button id="btnPlaybackSearchDate" class="btn-success btn-sm">🔍 Buscar</button>
              </div>
              <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                <button id="btnPlaybackBack15" class="btn-secondary btn-sm">⏪ -15m</button>
                <button id="btnPlaybackPlayPause" class="btn-primary btn-sm">⏸ Pausar</button>
                <button id="btnPlaybackFwd15" class="btn-secondary btn-sm">+15m ⏩</button>
                <button id="btnPlaybackSpeed" class="btn-secondary btn-sm">⏩ 1×</button>
              </div>
            </div>
            <div class="playback-screen">
              <canvas id="playbackVideoCanvas" width="960" height="440"></canvas>
            </div>
            <div class="timeline-box">
              <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                  <span id="playbackDateStatus" class="badge badge-green">✓ Grabación disponible</span>
                  <span style="font-size:.74rem;color:#38bdf8;">■ Continuo</span>
                  <span style="font-size:.74rem;color:#fbbf24;">■ Movimiento</span>
                  <span style="font-size:.74rem;color:#ef4444;">■ Alarma IA</span>
                </div>
                <strong id="playbackTimeLabel" style="font-family:monospace;color:#22d3ee;">-- 13:35:00</strong>
              </div>
              <div id="playbackTimelineBar" class="timeline-bar"></div>
              <div class="tl-hours">
                <span>00:00</span><span>03:00</span><span>06:00</span><span>09:00</span>
                <span>12:00</span><span>15:00</span><span>18:00</span><span>21:00</span><span>24:00</span>
              </div>
              <div id="playbackQuickEvents" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;"></div>
            </div>
          </div>
        </div>

        <!-- TAB 6: CONFIGURACIÓN DE RED DEL DVR/NVR + ACCESO REMOTO P2P Y QR -->
        <div id="nvrTab-network" class="nvr-tab-pane">
          <div class="nvr-scroll-pane">
            <div class="net-p2p-grid">
              <!-- Columna 1: TCP/IP y Puertos -->
              <div class="nvr-section-box" style="display:flex;flex-direction:column;gap:10px;">
                <div class="nvr-section-header" style="margin-bottom:4px;">
                  <h3>🔌 Configuración TCP/IP del Grabador</h3>
                  <label style="display:flex;align-items:center;gap:6px;font-size:.8rem;cursor:pointer;">
                    <input type="checkbox" id="netDhcp"> DHCP Automático
                  </label>
                </div>
                <div class="net-form-grid">
                  <div>
                    <label class="field-label">Dirección IPv4 del DVR/NVR</label>
                    <input type="text" id="netIp" class="soc-input" value="192.168.1.200">
                  </div>
                  <div>
                    <label class="field-label">Máscara de Subred</label>
                    <input type="text" id="netMask" class="soc-input" value="255.255.255.0">
                  </div>
                  <div>
                    <label class="field-label">Puerta de Enlace (Gateway)</label>
                    <input type="text" id="netGateway" class="soc-input" value="192.168.1.1">
                  </div>
                  <div>
                    <label class="field-label">DNS Primario (Internet)</label>
                    <input type="text" id="netDns1" class="soc-input" value="8.8.8.8">
                  </div>
                  <div>
                    <label class="field-label">DNS Secundario</label>
                    <input type="text" id="netDns2" class="soc-input" value="1.1.1.1">
                  </div>
                  <div>
                    <label class="field-label">Puerto HTTP / Web</label>
                    <input type="number" id="netHttpPort" class="soc-input" value="80">
                  </div>
                  <div>
                    <label class="field-label">Puerto Servidor (Media)</label>
                    <input type="number" id="netSrvPort" class="soc-input" value="8000">
                  </div>
                  <div>
                    <label class="field-label">Puerto RTSP (Streaming)</label>
                    <input type="number" id="netRtspPort" class="soc-input" value="554">
                  </div>
                </div>
                <label style="display:flex;align-items:center;gap:8px;font-size:.8rem;cursor:pointer;">
                  <input type="checkbox" id="netUpnp" checked> Habilitar UPnP / Mapeo Automático de Puertos
                </label>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:4px;">
                  <button id="btnNetApply" class="btn-primary btn-sm">💾 Guardar Red</button>
                  <button id="btnNetPing" class="btn-secondary btn-sm">🌐 Probar Internet / Ping DNS</button>
                </div>
                <div id="netDiagBox" class="soc-alert info" style="margin:4px 0 0;font-size:.78rem;">
                  Red LAN configurada. Haga clic en "Probar Internet" para verificar salida WAN.
                </div>
              </div>

              <!-- Columna 2: Acceso Remoto Cloud P2P + Código QR -->
              <div class="nvr-section-box" style="display:flex;flex-direction:column;gap:10px;">
                <div class="nvr-section-header" style="margin-bottom:4px;">
                  <h3>☁ Acceso Remoto Externo (P2P / QR)</h3>
                  <span id="p2pStatusBadge" class="badge badge-green">● EN LÍNEA</span>
                </div>
                <label style="display:flex;align-items:center;gap:8px;font-size:.84rem;font-weight:600;cursor:pointer;">
                  <input type="checkbox" id="p2pEnabled" checked> Habilitar Acceso a Plataforma Cloud P2P (Ver desde afuera)
                </label>
                <div class="net-form-grid">
                  <div>
                    <label class="field-label">Plataforma / App Móvil</label>
                    <input type="text" id="p2pPlatform" class="soc-input" readonly>
                  </div>
                  <div>
                    <label class="field-label">Número de Serie (S/N)</label>
                    <input type="text" id="p2pSerial" class="soc-input" readonly style="font-family:monospace;color:#38bdf8;">
                  </div>
                  <div style="grid-column:1/3;">
                    <label class="field-label">Código de Verificación / Encriptación (mín. 6 caracteres)</label>
                    <div style="display:flex;gap:6px;">
                      <input type="text" id="p2pVerifCode" class="soc-input" value="CCTV2026" maxlength="12" style="font-family:monospace;font-weight:700;">
                      <button id="btnCopyP2p" class="btn-secondary btn-sm">📋 Copiar</button>
                    </div>
                  </div>
                </div>

                <!-- QR + Simulador Celular 4G/5G lado a lado -->
                <div class="qr-phone-wrap">
                  <div class="qr-card">
                    <canvas id="p2pQrCanvas" width="164" height="164"></canvas>
                    <div style="font-size:.71rem;color:#0f172a;font-weight:700;margin-top:4px;">ESCANEAR CON APP MÓVIL</div>
                    <div id="p2pQrCaption" style="font-size:.66rem;color:#475569;font-family:monospace;">S/N: ---</div>
                  </div>
                  <div class="phone-mockup">
                    <div class="phone-notch">
                      <span>📶 5G</span>
                      <span id="phoneAppTitle">Hik-Connect</span>
                      <span>🔋 94%</span>
                    </div>
                    <canvas id="phoneLiveCanvas" width="240" height="150"></canvas>
                    <div class="phone-footer" id="phoneConnStatus">Conectado vía Cloud P2P (Remoto)</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- =========================================================================
       MODAL DE COTIZACIÓN COMERCIAL Y GENERADOR DE PDF
       ========================================================================= -->
  <div id="quotePdfModal" class="nvr-modal-backdrop">
    <div class="nvr-os-shell" style="max-width:1020px;max-height:860px;">
      <div class="nvr-topbar">
        <strong style="color:#38bdf8;font-size:1rem;">📄 Cotización Comercial CCTV y Exportación PDF</strong>
        <button id="btnCloseQuoteModal" class="btn-danger btn-sm">✕ Cerrar</button>
      </div>
      <div class="nvr-scroll-pane" style="gap:14px;">
        <div class="nvr-section-box" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:10px;align-items:end;">
          <div>
            <label class="field-label">Cliente / Estudiante</label>
            <input type="text" id="qClienteNombre" class="soc-input" placeholder="Nombre completo">
          </div>
          <div>
            <label class="field-label">NIT / Documento</label>
            <input type="text" id="qClienteDoc" class="soc-input" placeholder="C.C. / NIT">
          </div>
          <div>
            <label class="field-label">Moneda</label>
            <select id="qMoneda" class="soc-select">
              <option value="USD">Dólares (USD $)</option>
              <option value="COP">Pesos Colombianos (COP $)</option>
            </select>
          </div>
          <div>
            <label class="field-label">TRM (si COP)</label>
            <input type="number" id="qTrm" class="soc-input" value="4200" step="50">
          </div>
          <div>
            <label class="field-label">IVA (%)</label>
            <input type="number" id="qIva" class="soc-input" value="19" min="0" max="30">
          </div>
          <label style="display:flex;align-items:center;gap:6px;font-size:.8rem;padding-bottom:6px;cursor:pointer;">
            <input type="checkbox" id="qManoObra" checked> Incluir Instalación ($35/pto)
          </label>
        </div>

        <div class="nvr-section-box" style="overflow-x:auto;">
          <table class="nvr-table">
            <thead>
              <tr>
                <th>#</th><th>Categoría</th><th>Referencia / Descripción</th><th>Cant.</th><th>Vr. Unitario</th><th>Subtotal</th>
              </tr>
            </thead>
            <tbody id="quotePreviewBody"></tbody>
          </table>
          <div id="quoteTotalsBox" style="margin-top:14px;display:flex;justify-content:flex-end;gap:24px;font-family:monospace;font-size:.92rem;"></div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
          <small style="color:#94a3b8;">El PDF incluye imagen del plano arquitectónico con las cámaras, conos FOV, cableado, desglose de precios y calificación técnica.</small>
          <div style="display:flex;gap:10px;">
            <a href="evaluacion.php?plano=<?= urlencode($plano['codigo']) ?>" class="btn-secondary">🖨 Abrir Vista Completa</a>
            <button id="btnDownloadPdfNow" class="btn-success">⬇ Descargar Cotización PDF</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div id="toastContainer"></div>

  <!-- Datos embebidos 100% sin BD -->
  <script>
    window.CCTV_BOOT = {
      plano: <?= json_encode($plano, JSON_UNESCAPED_UNICODE) ?>,
      catalogs: {
        camaras: <?= json_encode($camaras, JSON_UNESCAPED_UNICODE) ?>,
        grabadores: <?= json_encode($grabadores, JSON_UNESCAPED_UNICODE) ?>,
        almacenamientos: <?= json_encode($almacenamientos, JSON_UNESCAPED_UNICODE) ?>
      }
    };
  </script>
  <script src="assets/js/validador.js?v=<?= @filemtime(__DIR__ . '/assets/js/validador.js') ?: time() ?>"></script>
  <script src="assets/js/plano_cad.js?v=<?= @filemtime(__DIR__ . '/assets/js/plano_cad.js') ?: time() ?>"></script>
  <script src="assets/js/motor_video.js?v=<?= @filemtime(__DIR__ . '/assets/js/motor_video.js') ?: time() ?>"></script>
  <script src="assets/js/dvr_nvr_os.js?v=<?= @filemtime(__DIR__ . '/assets/js/dvr_nvr_os.js') ?: time() ?>"></script>
  <script src="assets/js/cotizacion_pdf.js?v=<?= @filemtime(__DIR__ . '/assets/js/cotizacion_pdf.js') ?: time() ?>"></script>
  <script>
    (function () {
      'use strict';
      const { plano, catalogs } = window.CCTV_BOOT;
      const STORAGE_KEY = 'cctv_project_' + plano.codigo;
      const PROFILE_KEY = 'cctv_sim_profile_v1';

      window.showToast = function (msg, kind = 'info') {
        const tc = document.getElementById('toastContainer');
        const el = document.createElement('div');
        el.className = 'toast ' + kind;
        el.textContent = msg;
        tc.appendChild(el);
        setTimeout(() => el.remove(), 3400);
      };

      // Cargar perfil del estudiante/cliente
      let profile = { nombre: 'Estudiante CCTV', documento: 'SIN-DOC', empresa: 'Ingeniería CCTV Profesional' };
      try {
        profile = { ...profile, ...JSON.parse(localStorage.getItem(PROFILE_KEY) || '{}') };
      } catch (e) {}

      // Cargar o inicializar estado del proyecto en localStorage (100% sin BD)
      let state = {
        plano_codigo: plano.codigo,
        estudiante_nombre: profile.nombre,
        documento_id: profile.documento,
        empresa: profile.empresa,
        cameras: [],
        devices: [],
        cables: [],
        nvrConfig: {
          channels: [],
          bays: [],
          raid: 'JBOD',
          overwrite: true,
        },
      };

      try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved) {
          const parsed = JSON.parse(saved);
          if (parsed && Array.isArray(parsed.cameras)) {
            const usedIds = new Set();
            parsed.cameras = parsed.cameras.map((c, idx) => {
              let id = String(c.id || '');
              if (!id.startsWith('CAM-') || usedIds.has(id)) {
                id = `CAM-MIG-${Date.now()}-${idx + 1}`;
              }
              usedIds.add(id);
              return { ...c, id };
            });
            state = { ...state, ...parsed, estudiante_nombre: profile.nombre, documento_id: profile.documento, empresa: profile.empresa };
          }
        }
      } catch (e) {}

      function persistState() {
        try {
          localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
          localStorage.setItem('cctv_last_plan_code', plano.codigo);
        } catch (e) {}
      }

      // Instanciar controlador NVR OS y Plano CAD
      const nvr = new window.DvrNvrOS.NvrController({
        state,
        plano,
        catalogs,
        onUpdate: () => {
          cad.render();
          refreshAllUi();
          persistState();
        },
      });

      const cad = new window.PlanoCAD.PlanoCADController({
        plano,
        state,
        onChange: () => {
          refreshAllUi();
          persistState();
        },
        onSelect: (sel) => {
          renderInspector(sel);
          refreshAllUi();
        },
        onOpenNvr: () => nvr.open(),
      });

      // =======================================================================
      // CATÁLOGO IZQUIERDO: 200 CÁMARAS + 16 GRABADORES + CABLES
      // =======================================================================
      document.querySelectorAll('.panel-tab').forEach(btn => {
        btn.addEventListener('click', () => {
          const t = btn.dataset.ltab;
          document.querySelectorAll('.panel-tab').forEach(b => b.classList.toggle('active', b === btn));
          ['camaras', 'equipos', 'cables'].forEach(id => {
            document.getElementById('ltab-' + id).style.display = (id === t) ? 'flex' : 'none';
          });
          if (t === 'cables') renderLaidCables();
        });
      });

      const camListEl = document.getElementById('camCatalogList');
      function renderCameraCatalog() {
        const q = document.getElementById('fltCamSearch').value.trim().toLowerCase();
        const marca = document.getElementById('fltCamMarca').value;
        const tec = document.getElementById('fltCamTec').value;
        const forma = document.getElementById('fltCamForma').value;
        const ipF = document.getElementById('fltCamIp').value;

        const filtered = catalogs.camaras.filter(c => {
          if (marca && c.marca !== marca) return false;
          if (tec && c.tecnologia !== tec) return false;
          if (forma && c.factor_forma !== forma) return false;
          if (ipF === 'EXT' && (c.proteccion_ip === 'IP20' || c.proteccion_ip === 'IP30')) return false;
          if (ipF === 'INT' && c.proteccion_ip !== 'IP20') return false;
          if (q) {
            const hay = `${c.referencia} ${c.marca} ${c.tecnologia} ${c.factor_forma} ${c.lente_mm} ${c.vision_nocturna}`.toLowerCase();
            if (!hay.includes(q)) return false;
          }
          return true;
        });

        document.getElementById('camCountLbl').textContent = `${filtered.length} / 200 cámaras`;
        camListEl.innerHTML = '';

        filtered.forEach(c => {
          const item = document.createElement('div');
          item.className = 'cat-item';
          item.draggable = true;
          const isExt = c.proteccion_ip !== 'IP20';
          item.innerHTML = `
            <div class="cat-item-top">
              <span class="cat-brand">${c.marca} · ${c.factor_forma}</span>
              <span style="font-family:monospace;font-size:.74rem;color:#34d399;font-weight:700;">$${c.precio_referencia}</span>
            </div>
            <div class="cat-ref">${c.referencia}</div>
            <div class="cat-specs">
              <span class="spec-chip">${c.tecnologia.replace('_', ' ')}</span>
              <span class="spec-chip">${c.resolucion_mp}MP</span>
              <span class="spec-chip">${c.lente_mm} (${c.angulo_fov}°)</span>
              <span class="spec-chip ${c.vision_nocturna === 'FullColor' ? 'fc' : ''}">${c.vision_nocturna === 'FullColor' ? 'ColorVu' : c.vision_nocturna} ${c.alcance_ir_metros}m</span>
              <span class="spec-chip ${isExt ? 'ext' : 'int'}">${c.proteccion_ip}${c.antivandalica_ik10 ? ' IK10' : ''}</span>
            </div>
          `;
          item.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('application/json', JSON.stringify({ kind: 'camera', spec: c }));
          });
          item.addEventListener('click', () => {
            document.querySelectorAll('.cat-item.selected-tool').forEach(el => el.classList.remove('selected-tool'));
            item.classList.add('selected-tool');
            cad.setMode('place_cam', c);
            updateToolbarActive();
            window.showToast(`Clic en cualquier lugar del plano para colocar ${c.referencia}`, 'info');
          });
          camListEl.appendChild(item);
        });
      }

      ['fltCamSearch', 'fltCamMarca', 'fltCamTec', 'fltCamForma', 'fltCamIp'].forEach(id => {
        document.getElementById(id).addEventListener('input', renderCameraCatalog);
        document.getElementById(id).addEventListener('change', renderCameraCatalog);
      });
      renderCameraCatalog();

      // Grabadores en pestaña Equipos
      const recListEl = document.getElementById('recCatalogList');
      catalogs.grabadores.forEach(g => {
        const item = document.createElement('div');
        item.className = 'cat-item';
        item.draggable = true;
        item.innerHTML = `
          <div class="cat-item-top">
            <span class="cat-brand">${g.marca} · ${g.tipo.replace('_', ' ')}</span>
            <span style="font-family:monospace;font-size:.74rem;color:#34d399;font-weight:700;">$${g.precio_referencia}</span>
          </div>
          <div class="cat-ref">${g.referencia}</div>
          <div class="cat-specs">
            <span class="spec-chip">${g.canales_totales} CH</span>
            <span class="spec-chip">${g.bahias_sata} SATA</span>
            <span class="spec-chip">${g.ancho_banda_mbps} Mbps</span>
            ${g.puertos_poe > 0 ? `<span class="spec-chip ext">${g.puertos_poe} PoE (${g.presupuesto_poe_watts}W)</span>` : ''}
            ${g.soporta_raid ? '<span class="spec-chip fc">RAID</span>' : ''}
          </div>
        `;
        item.addEventListener('dragstart', (e) => {
          e.dataTransfer.setData('application/json', JSON.stringify({ kind: 'device', tipo_equipo: 'grabador', spec: g }));
        });
        item.addEventListener('click', () => {
          cad.addDevice('grabador', g, plano.recommended_rack?.x || 150, plano.recommended_rack?.y || 130);
        });
        recListEl.appendChild(item);
      });

      document.querySelectorAll('[data-add-infra]').forEach(btn => {
        btn.addEventListener('click', () => {
          const tipo = btn.dataset.addInfra;
          cad.setMode('place_dev', { tipo_equipo: tipo, spec: {} });
          window.showToast('Haga clic en el plano donde desea ubicar el equipo.', 'info');
        });
      });

      function renderLaidCables() {
        const list = document.getElementById('laidCablesList');
        list.innerHTML = '';
        if (state.cables.length === 0) {
          list.innerHTML = '<div style="color:#64748b;font-size:.78rem;padding:12px;">No hay cables trazados aún.</div>';
          return;
        }
        state.cables.forEach(cb => {
          const isOver = cb.tipo.startsWith('UTP') && cb.longitud_m > 100;
          const div = document.createElement('div');
          div.className = 'cat-item';
          div.style.cursor = 'default';
          div.innerHTML = `
            <div class="cat-item-top">
              <strong style="font-size:.77rem;color:${isOver ? '#f87171' : '#38bdf8'};">${cb.tipo.replace('_', ' ')}</strong>
              <span style="font-family:monospace;font-size:.77rem;">${cb.longitud_m.toFixed(1)} m</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:4px;">
              <small style="color:#94a3b8;">${isOver ? '⚠ Excede 100m PoE' : '✓ Enlace físico OK'}</small>
              <button class="btn-danger btn-sm" style="padding:2px 7px;">Eliminar</button>
            </div>
          `;
          div.querySelector('button').addEventListener('click', () => {
            state.cables = state.cables.filter(x => x.id !== cb.id);
            cad.render();
            refreshAllUi();
            persistState();
          });
          list.appendChild(div);
        });
      }

      // =======================================================================
      // BARRA DE HERRAMIENTAS CAD
      // =======================================================================
      function updateToolbarActive() {
        document.getElementById('toolSelect').classList.toggle('active', cad.mode === 'select');
        document.getElementById('toolCable').classList.toggle('active', cad.mode === 'cable');
      }
      document.getElementById('toolSelect').addEventListener('click', () => { cad.setMode('select'); updateToolbarActive(); });
      document.getElementById('toolCable').addEventListener('click', () => {
        cad.setCableType(document.getElementById('selCableType').value);
        cad.setMode('cable');
        updateToolbarActive();
        window.showToast('Modo Cableado activo: clic en Cámara → clic en Grabador/Switch.', 'info');
      });
      document.getElementById('btnStartCableTool').addEventListener('click', () => document.getElementById('toolCable').click());
      document.getElementById('selCableType').addEventListener('change', (e) => cad.setCableType(e.target.value));
      document.getElementById('btnZoomIn').addEventListener('click', () => cad.setZoom(1.18));
      document.getElementById('btnZoomOut').addEventListener('click', () => cad.setZoom(0.84));
      document.getElementById('btnFit').addEventListener('click', () => cad.fitToViewport());
      document.getElementById('btnToggleTheme').addEventListener('click', (e) => {
        const next = cad.temaPlano === 'cad' ? 'dark' : 'cad';
        cad.setTema(next);
        e.target.textContent = next === 'cad' ? '📐 Papel CAD' : '🌌 Blueprint SOC';
      });
      document.getElementById('btnToggleCones').addEventListener('click', (e) => {
        cad.showCones = !cad.showCones;
        e.target.classList.toggle('active', cad.showCones);
        cad.render();
      });
      document.getElementById('btnToggleCritical').addEventListener('click', (e) => {
        cad.showCritical = !cad.showCritical;
        e.target.classList.toggle('active', cad.showCritical);
        cad.render();
      });
      document.getElementById('btnClearAll').addEventListener('click', () => {
        if (!confirm('¿Limpiar todas las cámaras, equipos y cables de este plano?')) return;
        state.cameras = [];
        state.devices = [];
        state.cables = [];
        state.nvrConfig = { channels: [], bays: [], raid: 'JBOD', overwrite: true };
        cad.select(null);
        cad.render();
        refreshAllUi();
        persistState();
      });
      document.getElementById('btnOpenNvrTop').addEventListener('click', () => nvr.open());
      document.getElementById('btnQuickSave').addEventListener('click', () => {
        persistState();
        window.showToast('✓ Proyecto guardado localmente en el navegador.', 'ok');
      });

      // =======================================================================
      // INSPECTOR DE PROPIEDADES (ROTACIÓN 360°, FOV, AUTO-CABLE)
      // =======================================================================
      function renderInspector(sel) {
        const box = document.getElementById('inspectorPanel');
        if (!sel) {
          box.innerHTML = `
            <div class="inspector-title"><span>⚙ Inspector de Propiedades</span></div>
            <div style="color:#64748b;font-size:.79rem;line-height:1.5;">
              Haga clic sobre una <strong>cámara fija</strong> en el plano para <strong>rotar su visión 360°</strong>, ajustar apertura FOV, cablearla o eliminarla.
            </div>`;
          return;
        }

        if (sel.kind === 'camera') {
          const cam = state.cameras.find(c => c.id === sel.id);
          if (!cam) return;
          const interior = window.CCTVValidador.isInterior(cam.x, cam.y, plano.interior_rects);
          const zona = window.CCTVValidador.detectCameraZone(cam, plano);
          const isVarifocal = String(cam.lente_mm).includes('-');

          box.innerHTML = `
            <div class="inspector-title">
              <span>📷 ${cam.nombre} <small style="color:#10b981;">(📌 Fija)</small></span>
              <span class="badge ${interior ? 'badge-blue' : 'badge-amber'}">${interior ? 'Interior' : 'Exterior'}</span>
            </div>
            <div style="font-size:.76rem;color:#94a3b8;margin-bottom:8px;">
              <strong style="color:#f1f5f9;">${cam.marca} ${cam.referencia}</strong> · $${cam.precio_referencia}<br>
              Zona enfocada: <strong id="inspZonaLbl" style="color:#38bdf8;">${zona}</strong>
            </div>
            <div style="position:relative;border:1px solid #334155;border-radius:6px;overflow:hidden;margin-bottom:8px;background:#000;">
              <canvas id="inspectorLiveCanvas" width="320" height="175" style="width:100%;height:auto;display:block;"></canvas>
              <button id="btnInspNight" class="btn-secondary btn-sm" style="position:absolute;top:5px;right:5px;padding:2px 7px;font-size:.68rem;opacity:.9;">☀ Día</button>
            </div>
            <div class="prop-grid">
              <div class="prop-box"><div class="prop-k">Resolución</div><div class="prop-v">${cam.resolucion_mp} MP</div></div>
              <div class="prop-box"><div class="prop-k">Protección</div><div class="prop-v">${cam.proteccion_ip}${cam.antivandalica_ik10 ? ' IK10' : ''}</div></div>
              <div class="prop-box"><div class="prop-k">Nocturna</div><div class="prop-v">${cam.vision_nocturna} ${cam.alcance_ir_metros}m</div></div>
              <div class="prop-box"><div class="prop-k">Consumo</div><div class="prop-v">${cam.consumo_watts} W</div></div>
            </div>

            <label class="field-label" style="margin-top:8px;">🔄 Rotación de Visión (0° – 360°): <strong id="lblRotVal" style="color:#38bdf8;">${cam.rotacion}°</strong></label>
            <div class="range-row">
              <button id="btnRotM15" class="btn-secondary btn-sm">-15°</button>
              <input type="range" id="rngRot" min="0" max="359" value="${cam.rotacion}">
              <button id="btnRotP15" class="btn-secondary btn-sm">+15°</button>
            </div>

            <label class="field-label" style="margin-top:6px;">🔭 Apertura FOV (${isVarifocal ? 'Varifocal' : 'Lente ' + cam.lente_mm}): <strong id="lblFovVal" style="color:#38bdf8;">${cam.fov_actual}°</strong></label>
            <div class="range-row">
              <input type="range" id="rngFov" min="28" max="${cam.angulo_fov >= 350 ? 360 : 130}" value="${cam.fov_actual}" ${cam.angulo_fov >= 350 ? 'disabled' : ''}>
            </div>

            <div style="background:#0b1220;border:1px solid #24334a;border-radius:6px;padding:8px;margin-top:8px;">
              <label style="display:flex;align-items:center;justify-content:space-between;font-size:.76rem;font-weight:700;cursor:pointer;margin-bottom:6px;">
                <span>🏃 Activar por Movimiento</span>
                <input type="checkbox" id="chkInspMotion" ${cam.motion_enabled !== false ? 'checked' : ''} style="accent-color:#10b981;">
              </label>
              <select id="selInspRecMode" class="soc-select" style="padding:5px 8px;font-size:.76rem;">
                <option value="continuo" ${(cam.recording_mode || 'continuo') === 'continuo' ? 'selected' : ''}>Grabación Continua 24/7</option>
                <option value="movimiento" ${cam.recording_mode === 'movimiento' ? 'selected' : ''}>Solo al Detectar Movimiento</option>
                <option value="desactivado" ${cam.recording_mode === 'desactivado' ? 'selected' : ''}>Sin Grabación (Solo Vivo)</option>
              </select>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:10px;">
              <button id="btnAutoCable" class="btn-primary btn-sm">🔌 Auto-Cablear</button>
              <button id="btnDelSel" class="btn-danger btn-sm">🗑 Eliminar</button>
            </div>
          `;

          const syncCamMotionToChannel = () => {
            if (!Array.isArray(state.nvrConfig.channels)) state.nvrConfig.channels = [];
            let ch = state.nvrConfig.channels.find(c => c.cameraId === cam.id);
            if (ch) {
              ch.motion_enabled = cam.motion_enabled !== false;
              ch.recording_mode = cam.recording_mode || 'continuo';
              ch.recording_enabled = ch.recording_mode !== 'desactivado';
            }
            refreshAllUi();
            persistState();
          };
          document.getElementById('chkInspMotion').addEventListener('change', (e) => {
            cam.motion_enabled = e.target.checked;
            if (!cam.motion_enabled && cam.recording_mode === 'movimiento') {
              cam.recording_mode = 'continuo';
              document.getElementById('selInspRecMode').value = 'continuo';
            }
            syncCamMotionToChannel();
            window.showToast(`${cam.nombre}: Detección de movimiento ${cam.motion_enabled ? 'ACTIVADA' : 'DESACTIVADA'}.`, 'info');
          });
          document.getElementById('selInspRecMode').addEventListener('change', (e) => {
            cam.recording_mode = e.target.value;
            if (cam.recording_mode === 'movimiento') {
              cam.motion_enabled = true;
              document.getElementById('chkInspMotion').checked = true;
            }
            syncCamMotionToChannel();
            window.showToast(`${cam.nombre}: Modo cambiado a ${e.target.options[e.target.selectedIndex].text}.`, 'ok');
          });

          const updRot = (v) => {
            cam.rotacion = (Number(v) + 360) % 360;
            document.getElementById('rngRot').value = cam.rotacion;
            document.getElementById('lblRotVal').textContent = cam.rotacion + '°';
            cad.render();
            refreshAllUi();
            persistState();
          };
          document.getElementById('rngRot').addEventListener('input', (e) => updRot(e.target.value));
          document.getElementById('btnRotM15').addEventListener('click', () => updRot(cam.rotacion - 15));
          document.getElementById('btnRotP15').addEventListener('click', () => updRot(cam.rotacion + 15));
          document.getElementById('rngFov').addEventListener('input', (e) => {
            cam.fov_actual = Number(e.target.value);
            document.getElementById('lblFovVal').textContent = cam.fov_actual + '°';
            cad.render();
            refreshAllUi();
            persistState();
          });
          document.getElementById('btnAutoCable').addEventListener('click', () => cad.autoCableCamera(cam.id));
          document.getElementById('btnDelSel').addEventListener('click', () => cad.deleteSelected());
        } else if (sel.kind === 'device') {
          const dev = state.devices.find(d => d.id === sel.id);
          if (!dev) return;
          const isRec = dev.tipo_equipo === 'grabador';
          box.innerHTML = `
            <div class="inspector-title"><span>🖥 ${dev.nombre}</span></div>
            <div style="font-size:.78rem;color:#cbd5e1;margin-bottom:10px;">
              ${isRec
                ? `Tipo: <strong>${dev.spec.tipo}</strong> · ${dev.spec.canales_totales} CH · ${dev.spec.bahias_sata} SATA · ${dev.spec.ancho_banda_mbps} Mbps · $${dev.spec.precio_referencia}`
                : `Equipo de infraestructura: <strong>${dev.tipo_equipo.replace('_', ' ')}</strong>`
              }
            </div>
            <div style="display:flex;gap:8px;">
              ${isRec ? '<button id="btnOpenNvrInsp" class="btn-primary btn-sm" style="flex:1;">🖥 Abrir Interfaz OS</button>' : ''}
              <button id="btnDelSel" class="btn-danger btn-sm">🗑 Eliminar</button>
            </div>
          `;
          if (isRec) document.getElementById('btnOpenNvrInsp').addEventListener('click', () => nvr.open());
          document.getElementById('btnDelSel').addEventListener('click', () => cad.deleteSelected());
        } else if (sel.kind === 'cable') {
          const cb = state.cables.find(c => c.id === sel.id);
          if (!cb) return;
          box.innerHTML = `
            <div class="inspector-title"><span>🔌 Cable Seleccionado</span></div>
            <div style="font-size:.8rem;color:#cbd5e1;margin-bottom:10px;">
              Tipo: <strong>${cb.tipo.replace('_', ' ')}</strong><br>
              Longitud medida: <strong>${cb.longitud_m.toFixed(1)} metros</strong>
            </div>
            <button id="btnDelSel" class="btn-danger btn-sm" style="width:100%;">🗑 Eliminar Cable</button>
          `;
          document.getElementById('btnDelSel').addEventListener('click', () => cad.deleteSelected());
        }
      }

      // =======================================================================
      // ACTUALIZACIÓN DE HUD, COBERTURA EN VIVO Y ALERTAS
      // =======================================================================
      function refreshAllUi() {
        const ev = window.CCTVValidador.evaluar(state, plano);
        const cot = window.CCTVValidador.calcularCotizacion(state, plano, { moneda: 'USD', ivaPct: 19 });

        // Top score pill
        const pill = document.getElementById('liveScorePill');
        pill.className = 'live-score-pill ' + (ev.puntaje_total >= 75 ? '' : (ev.puntaje_total >= 45 ? 'warn' : 'low'));
        document.getElementById('topScoreVal').textContent = ev.puntaje_total;
        document.getElementById('topCovVal').textContent = ev.cobertura_pct + '%';

        // HUD inferior
        document.getElementById('hudCamCount').textContent = state.cameras.length;
        document.getElementById('hudCableM').textContent = cot.resumen.metrosCable.toFixed(1) + ' m';
        document.getElementById('hudQuoteTotal').textContent = window.CCTVValidador.formatMoney(cot.total, 'USD');

        // Puntos críticos
        const cpBadge = document.getElementById('cpRatioBadge');
        cpBadge.textContent = `${ev.cubiertos}/${ev.total_cp}`;
        cpBadge.className = 'badge ' + (ev.cubiertos === ev.total_cp && ev.total_cp > 0 ? 'badge-green' : 'badge-red');

        const cpList = document.getElementById('cpStatusList');
        cpList.innerHTML = ev.cp_resultados.map(p => `
          <div class="cp-row ${p.cubierto ? 'ok' : 'miss'}">
            <div>
              <strong>${p.cubierto ? '✓' : '✗'} ${p.nombre}</strong>
              <div style="font-size:.69rem;color:#94a3b8;">${p.cubierto ? 'Visto por: ' + p.camaras.join(', ') : 'Sin cobertura directa (revise rotación o muros)'}</div>
            </div>
            <span class="badge ${p.exterior ? 'badge-amber' : 'badge-slate'}">${p.exterior ? 'Ext' : 'Int'}</span>
          </div>
        `).join('');

        // Lista individual de cámaras instaladas (cada una independiente)
        const instBadge = document.getElementById('installedCamsBadge');
        const instList = document.getElementById('installedCamsList');
        if (instBadge) instBadge.textContent = String(state.cameras.length);
        if (instList) {
          if (state.cameras.length === 0) {
            instList.innerHTML = '<div style="font-size:.75rem;color:#64748b;">Ninguna cámara colocada aún.</div>';
          } else {
            instList.innerHTML = '';
            state.cameras.forEach(cam => {
              const isSel = cad.selected && cad.selected.kind === 'camera' && cad.selected.id === cam.id;
              const row = document.createElement('div');
              row.className = 'cp-row';
              row.style.cursor = 'pointer';
              row.style.borderLeft = isSel ? '3px solid #38bdf8' : '3px solid #334155';
              row.style.background = isSel ? 'rgba(14,165,233,0.14)' : '#0b1220';
              row.innerHTML = `
                <div>
                  <strong style="color:${isSel ? '#38bdf8' : '#f1f5f9'};">${cam.nombre}</strong>
                  <div style="font-size:.69rem;color:#94a3b8;">${cam.referencia} · ${cam.rotacion}° · FOV ${cam.fov_actual}°</div>
                </div>
                <span class="badge ${isSel ? 'badge-blue' : 'badge-slate'}">${isSel ? 'Activa' : 'Seleccionar'}</span>
              `;
              row.addEventListener('click', () => cad.select({ kind: 'camera', id: cam.id }));
              instList.appendChild(row);
            });
          }
        }

        // PoE y Alertas
        document.getElementById('poeHudBadge').textContent = `PoE ${ev.poe.usado}/${ev.poe.presupuesto}W`;
        const diagList = document.getElementById('diagAlertList');
        if (ev.alertas.length === 0) {
          diagList.innerHTML = '<div class="diag-item ok">✓ Sin errores técnicos detectados. Montaje óptimo.</div>';
        } else {
          diagList.innerHTML = ev.alertas.slice(0, 8).map(a => `<div class="diag-item ${a.lvl}">${a.msg}</div>`).join('');
        }

        renderLaidCables();
      }

      // =======================================================================
      // MODAL DE COTIZACIÓN Y GENERACIÓN DE PDF
      // =======================================================================
      const quoteModal = document.getElementById('quotePdfModal');
      function getQuoteOptions() {
        return {
          moneda: document.getElementById('qMoneda').value,
          trm: Number(document.getElementById('qTrm').value || 4200),
          ivaPct: Number(document.getElementById('qIva').value || 19),
          incluirManoObra: document.getElementById('qManoObra').checked,
        };
      }

      function renderQuotePreview() {
        const opts = getQuoteOptions();
        const cot = window.CCTVValidador.calcularCotizacion(state, plano, opts);
        const fmt = v => window.CCTVValidador.formatMoney(v, cot.moneda);
        const tbody = document.getElementById('quotePreviewBody');

        if (cot.filas.length === 0) {
          tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#64748b;padding:24px;">Coloque cámaras, grabador y cableado en el plano para generar la cotización.</td></tr>';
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

        document.getElementById('quoteTotalsBox').innerHTML = `
          <div>Subtotal: <strong>${fmt(cot.subtotal)}</strong></div>
          <div>IVA (${cot.ivaPct}%): <strong>${fmt(cot.iva)}</strong></div>
          <div style="color:#34d399;font-size:1.05rem;">TOTAL: <strong>${fmt(cot.total)}</strong></div>
        `;
      }

      document.getElementById('btnOpenQuoteModal').addEventListener('click', () => {
        document.getElementById('qClienteNombre').value = state.estudiante_nombre || '';
        document.getElementById('qClienteDoc').value = state.documento_id || '';
        renderQuotePreview();
        quoteModal.classList.add('open');
      });
      document.getElementById('btnCloseQuoteModal').addEventListener('click', () => quoteModal.classList.remove('open'));
      ['qMoneda', 'qTrm', 'qIva', 'qManoObra'].forEach(id => {
        document.getElementById(id).addEventListener('input', renderQuotePreview);
        document.getElementById(id).addEventListener('change', renderQuotePreview);
      });

      document.getElementById('btnDownloadPdfNow').addEventListener('click', async () => {
        const btn = document.getElementById('btnDownloadPdfNow');
        btn.disabled = true;
        btn.textContent = '⏳ Generando PDF con plano...';
        try {
          const opts = getQuoteOptions();
          const cliente = {
            nombre: document.getElementById('qClienteNombre').value.trim() || state.estudiante_nombre,
            documento: document.getElementById('qClienteDoc').value.trim() || state.documento_id,
            empresa: state.empresa,
          };
          state.estudiante_nombre = cliente.nombre;
          state.documento_id = cliente.documento;
          persistState();

          const ev = window.CCTVValidador.evaluar(state, plano);
          const cot = window.CCTVValidador.calcularCotizacion(state, plano, opts);
          const snap = await cad.exportSnapshotJpeg();
          // Guardar snapshot para evaluacion.php también
          try { sessionStorage.setItem('cctv_last_snapshot_' + plano.codigo, snap); } catch (e) {}

          const numCot = await window.CotizacionPDF.generarYDescargar({
            state, plano, evaluacion: ev, cotizacion: cot, snapshotJpeg: snap, cliente,
          });
          window.showToast(`✓ PDF ${numCot}.pdf descargado correctamente.`, 'ok');
        } catch (err) {
          console.error(err);
          window.showToast('Error al generar el PDF: ' + err.message, 'err');
        } finally {
          btn.disabled = false;
          btn.textContent = '⬇ Descargar Cotización PDF';
        }
      });

      // Guardar snapshot antes de navegar a evaluacion.php
      document.getElementById('btnGoEval').addEventListener('click', async (e) => {
        e.preventDefault();
        persistState();
        try {
          const snap = await cad.exportSnapshotJpeg();
          sessionStorage.setItem('cctv_last_snapshot_' + plano.codigo, snap);
        } catch (err) {}
        window.location.href = e.currentTarget.href;
      });

      // Inicializar UI y mini-monitor en vivo del inspector
      let inspNight = false;
      const inspStart = performance.now();
      document.getElementById('inspectorPanel').addEventListener('click', (e) => {
        if (e.target && e.target.id === 'btnInspNight') {
          inspNight = !inspNight;
          e.target.textContent = inspNight ? '🌙 Noche' : '☀ Día';
        }
      });

      function tickInspectorLive(now) {
        if (!nvr.isOpen && cad.selected && cad.selected.kind === 'camera') {
          const cvs = document.getElementById('inspectorLiveCanvas');
          const cam = state.cameras.find(c => c.id === cad.selected.id);
          if (cvs && cam) {
            const ctx = cvs.getContext('2d');
            const zona = window.CCTVValidador.detectCameraZone(cam, plano);
            const zLbl = document.getElementById('inspZonaLbl');
            if (zLbl) zLbl.textContent = zona;
            const t = (now - inspStart) / 1000;
            const ch = (state.nvrConfig.channels || []).find(c => c.cameraId === cam.id);
            const recMode = ch?.recording_mode || cam.recording_mode || 'continuo';
            const motOn = (ch ? ch.motion_enabled !== false : cam.motion_enabled !== false);
            const motTriggered = motOn && (Math.sin(t * 1.4) > -0.15);
            window.MotorVideoCCTV.renderSceneFrame(ctx, cvs.width, cvs.height, zona, t, {
              camName: cam.nombre,
              zona,
              night: inspNight,
              visionNocturna: cam.vision_nocturna,
              alcanceIr: cam.alcance_ir_metros,
              resMp: cam.resolucion_mp,
              fps: 25,
              bitrateKbps: cam.bitrate_kbps,
              isRecording: recMode === 'continuo' || (recMode === 'movimiento' && motTriggered),
              recordingMode: recMode,
              motionEnabled: motOn,
              motionTriggered: motTriggered,
            });
          }
        }
        requestAnimationFrame(tickInspectorLive);
      }
      requestAnimationFrame(tickInspectorLive);

      refreshAllUi();
    })();
  </script>
</body>
</html>
