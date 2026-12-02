<?php
/**
 * Instalador automático 1-clic para XAMPP / MySQL / MariaDB.
 * Crea la BD `simulador_cctv`, carga los 50 planos, 200 cámaras, 16 grabadores,
 * 22 almacenamientos y 8 escenarios de video, y genera /sql/seed_completo.sql actualizado.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/catalogo_seed.php';
require_once __DIR__ . '/config/planos_blueprints.php';

$resultado = null;
$error = null;
$sqlExportado = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['run'])) {
    try {
        $resultado = inicializarBaseDatos();
        // También generar el archivo /sql/seed_completo.sql completo con todos los INSERTs
        $sqlOut = generarScriptSeedSql();
        if (@file_put_contents(__DIR__ . '/sql/seed_completo.sql', $sqlOut) !== false) {
            $sqlExportado = true;
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

function sqlStr(string $v): string
{
    return "'" . str_replace(["\\", "'"], ["\\\\", "''"], $v) . "'";
}

function generarScriptSeedSql(): string
{
    $lines = [];
    $lines[] = "-- ====================================================================";
    $lines[] = "-- SIMULADOR CCTV PROFESIONAL - ESQUEMA Y SEED COMPLETO";
    $lines[] = "-- 50 Planos, 200 Cámaras, 16 Grabadores, 22 Almacenamientos, 8 Videos";
    $lines[] = "-- ====================================================================";
    $lines[] = "CREATE DATABASE IF NOT EXISTS simulador_cctv CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";
    $lines[] = "USE simulador_cctv;";
    $lines[] = "";
    $lines[] = "CREATE TABLE IF NOT EXISTS planos (";
    $lines[] = "    id INT AUTO_INCREMENT PRIMARY KEY,";
    $lines[] = "    codigo VARCHAR(20) UNIQUE NOT NULL,";
    $lines[] = "    nombre VARCHAR(100) NOT NULL,";
    $lines[] = "    categoria ENUM('Residencial','Comercial','Industrial','Corporativo','Urbano') NOT NULL,";
    $lines[] = "    archivo_svg VARCHAR(255) NOT NULL,";
    $lines[] = "    escala_px_metro DECIMAL(6,2) NOT NULL,";
    $lines[] = "    ancho_metros DECIMAL(6,2) NOT NULL,";
    $lines[] = "    alto_metros DECIMAL(6,2) NOT NULL,";
    $lines[] = "    ambiente ENUM('Interior','Exterior','Mixto') NOT NULL,";
    $lines[] = "    dias_retencion_min INT DEFAULT 15,";
    $lines[] = "    requerimiento_mision TEXT NOT NULL";
    $lines[] = ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $lines[] = "";
    $lines[] = "CREATE TABLE IF NOT EXISTS camaras_catalogo (";
    $lines[] = "    id INT AUTO_INCREMENT PRIMARY KEY,";
    $lines[] = "    referencia VARCHAR(60) UNIQUE NOT NULL,";
    $lines[] = "    marca VARCHAR(40) NOT NULL,";
    $lines[] = "    tecnologia ENUM('Analogica_HD','IP_PoE','WiFi','PTZ','Termica','LPR') NOT NULL,";
    $lines[] = "    factor_forma ENUM('Bullet','Domo','Turret','PTZ','Fisheye','Cubo') NOT NULL,";
    $lines[] = "    resolucion_mp DECIMAL(4,1) NOT NULL,";
    $lines[] = "    lente_mm VARCHAR(20) NOT NULL,";
    $lines[] = "    angulo_fov INT NOT NULL,";
    $lines[] = "    alcance_ir_metros INT NOT NULL,";
    $lines[] = "    vision_nocturna ENUM('IR_BN','FullColor','Termica') NOT NULL,";
    $lines[] = "    codec VARCHAR(20) NOT NULL,";
    $lines[] = "    bitrate_kbps INT NOT NULL,";
    $lines[] = "    consumo_watts DECIMAL(5,2) NOT NULL,";
    $lines[] = "    proteccion_ip VARCHAR(10) NOT NULL,";
    $lines[] = "    antivandalica_ik10 BOOLEAN DEFAULT FALSE,";
    $lines[] = "    precio_referencia DECIMAL(10,2) NOT NULL";
    $lines[] = ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $lines[] = "";
    $lines[] = "CREATE TABLE IF NOT EXISTS grabadores_catalogo (";
    $lines[] = "    id INT AUTO_INCREMENT PRIMARY KEY,";
    $lines[] = "    referencia VARCHAR(60) UNIQUE NOT NULL,";
    $lines[] = "    marca VARCHAR(40) NOT NULL,";
    $lines[] = "    tipo ENUM('DVR_XVR','NVR','NVR_PoE') NOT NULL,";
    $lines[] = "    canales_totales INT NOT NULL,";
    $lines[] = "    puertos_poe INT DEFAULT 0,";
    $lines[] = "    presupuesto_poe_watts INT DEFAULT 0,";
    $lines[] = "    bahias_sata INT NOT NULL,";
    $lines[] = "    capacidad_max_tb_bahia INT NOT NULL,";
    $lines[] = "    ancho_banda_mbps INT NOT NULL,";
    $lines[] = "    soporta_raid BOOLEAN DEFAULT FALSE";
    $lines[] = ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $lines[] = "";
    $lines[] = "CREATE TABLE IF NOT EXISTS almacenamientos_catalogo (";
    $lines[] = "    id INT AUTO_INCREMENT PRIMARY KEY,";
    $lines[] = "    referencia VARCHAR(60) UNIQUE NOT NULL,";
    $lines[] = "    marca VARCHAR(40) NOT NULL,";
    $lines[] = "    serie VARCHAR(40) NOT NULL,";
    $lines[] = "    tipo ENUM('HDD_Vigilancia','MicroSD_Industrial','HDD_Escritorio_NoApto') NOT NULL,";
    $lines[] = "    capacidad_gb INT NOT NULL,";
    $lines[] = "    velocidad_rpm INT DEFAULT 0,";
    $lines[] = "    cache_mb INT DEFAULT 0,";
    $lines[] = "    carga_trabajo_tb_ano INT NOT NULL";
    $lines[] = ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $lines[] = "";
    $lines[] = "CREATE TABLE IF NOT EXISTS videos_escenarios (";
    $lines[] = "    id INT AUTO_INCREMENT PRIMARY KEY,";
    $lines[] = "    zona_tipo VARCHAR(50) UNIQUE NOT NULL,";
    $lines[] = "    archivo_mp4 VARCHAR(255) NOT NULL,";
    $lines[] = "    descripcion VARCHAR(150) NOT NULL";
    $lines[] = ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $lines[] = "";
    $lines[] = "CREATE TABLE IF NOT EXISTS proyectos_estudiantes (";
    $lines[] = "    id INT AUTO_INCREMENT PRIMARY KEY,";
    $lines[] = "    estudiante_nombre VARCHAR(100) NOT NULL,";
    $lines[] = "    documento_id VARCHAR(30) NOT NULL,";
    $lines[] = "    plano_id INT NOT NULL,";
    $lines[] = "    grabador_id INT NULL,";
    $lines[] = "    configuracion_json LONGTEXT NOT NULL,";
    $lines[] = "    puntaje_evaluacion DECIMAL(5,2) DEFAULT 0,";
    $lines[] = "    retroalimentacion TEXT,";
    $lines[] = "    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,";
    $lines[] = "    FOREIGN KEY (plano_id) REFERENCES planos(id) ON DELETE CASCADE,";
    $lines[] = "    FOREIGN KEY (grabador_id) REFERENCES grabadores_catalogo(id) ON DELETE SET NULL";
    $lines[] = ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $lines[] = "";

    foreach (obtenerDefinicionesPlanos() as $p) {
        $esc = round(min(840.0 / $p['ancho_metros'], 540.0 / $p['alto_metros']), 2);
        $svg = 'assets/planos_svg/render.php?codigo=' . $p['codigo'];
        $lines[] = sprintf(
            "INSERT IGNORE INTO planos (codigo,nombre,categoria,archivo_svg,escala_px_metro,ancho_metros,alto_metros,ambiente,dias_retencion_min,requerimiento_mision) VALUES (%s,%s,%s,%s,%.2f,%.2f,%.2f,%s,%d,%s);",
            sqlStr($p['codigo']), sqlStr($p['nombre']), sqlStr($p['categoria']), sqlStr($svg),
            $esc, $p['ancho_metros'], $p['alto_metros'], sqlStr($p['ambiente']), $p['dias_retencion_min'], sqlStr($p['requerimiento_mision'])
        );
    }
    $lines[] = "";
    foreach (obtenerCatalogoCamarasSeed() as $c) {
        $lines[] = sprintf(
            "INSERT IGNORE INTO camaras_catalogo (referencia,marca,tecnologia,factor_forma,resolucion_mp,lente_mm,angulo_fov,alcance_ir_metros,vision_nocturna,codec,bitrate_kbps,consumo_watts,proteccion_ip,antivandalica_ik10,precio_referencia) VALUES (%s,%s,%s,%s,%.1f,%s,%d,%d,%s,%s,%d,%.2f,%s,%d,%.2f);",
            sqlStr($c['referencia']), sqlStr($c['marca']), sqlStr($c['tecnologia']), sqlStr($c['factor_forma']),
            $c['resolucion_mp'], sqlStr($c['lente_mm']), $c['angulo_fov'], $c['alcance_ir_metros'],
            sqlStr($c['vision_nocturna']), sqlStr($c['codec']), $c['bitrate_kbps'], $c['consumo_watts'],
            sqlStr($c['proteccion_ip']), $c['antivandalica_ik10'] ? 1 : 0, $c['precio_referencia']
        );
    }
    $lines[] = "";
    foreach (obtenerCatalogoGrabadoresSeed() as $g) {
        $lines[] = sprintf(
            "INSERT IGNORE INTO grabadores_catalogo (referencia,marca,tipo,canales_totales,puertos_poe,presupuesto_poe_watts,bahias_sata,capacidad_max_tb_bahia,ancho_banda_mbps,soporta_raid) VALUES (%s,%s,%s,%d,%d,%d,%d,%d,%d,%d);",
            sqlStr($g['referencia']), sqlStr($g['marca']), sqlStr($g['tipo']), $g['canales_totales'],
            $g['puertos_poe'], $g['presupuesto_poe_watts'], $g['bahias_sata'], $g['capacidad_max_tb_bahia'],
            $g['ancho_banda_mbps'], $g['soporta_raid'] ? 1 : 0
        );
    }
    $lines[] = "";
    foreach (obtenerCatalogoAlmacenamientosSeed() as $a) {
        $lines[] = sprintf(
            "INSERT IGNORE INTO almacenamientos_catalogo (referencia,marca,serie,tipo,capacidad_gb,velocidad_rpm,cache_mb,carga_trabajo_tb_ano) VALUES (%s,%s,%s,%s,%d,%d,%d,%d);",
            sqlStr($a['referencia']), sqlStr($a['marca']), sqlStr($a['serie']), sqlStr($a['tipo']),
            $a['capacidad_gb'], $a['velocidad_rpm'], $a['cache_mb'], $a['carga_trabajo_tb_ano']
        );
    }
    $lines[] = "";
    foreach (obtenerVideosEscenariosSeed() as $v) {
        $lines[] = sprintf(
            "INSERT IGNORE INTO videos_escenarios (zona_tipo,archivo_mp4,descripcion) VALUES (%s,%s,%s);",
            sqlStr($v['zona_tipo']), sqlStr($v['archivo_mp4']), sqlStr($v['descripcion'])
        );
    }
    return implode("\n", $lines) . "\n";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Instalador MySQL — Simulador CCTV Profesional</title>
  <link rel="stylesheet" href="assets/css/workspace.css">
</head>
<body class="soc-body" style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;">
  <div class="soc-card" style="max-width:620px;width:100%;padding:28px;">
    <h1 style="margin:0 0 8px;font-size:1.4rem;color:#38bdf8;">Inicializar Base de Datos MySQL (simulador_cctv)</h1>
    <p style="color:#94a3b8;font-size:.92rem;line-height:1.5;margin-top:0;">
      Crea las tablas e inserta los <strong>50 planos arquitectónicos</strong>, <strong>200 cámaras comerciales</strong>,
      <strong>16 grabadores DVR/XVR/NVR</strong>, <strong>22 almacenamientos</strong> y <strong>8 videos de escenarios</strong>.
    </p>

    <?php if ($error): ?>
      <div class="soc-alert danger">
        <strong>Error de conexión MySQL:</strong> <?= htmlspecialchars($error) ?><br>
        <small>Verifique que MySQL esté iniciado en el panel de control de XAMPP (usuario <code>root</code>, sin contraseña por defecto).</small>
      </div>
    <?php endif; ?>

    <?php if ($resultado): ?>
      <div class="soc-alert success">
        <strong>¡Base de datos inicializada correctamente!</strong>
        <ul style="margin:8px 0 0 18px;">
          <li>Planos cargados: <strong><?= $resultado['planos'] ?></strong></li>
          <li>Cámaras cargadas: <strong><?= $resultado['camaras'] ?></strong></li>
          <li>Grabadores cargados: <strong><?= $resultado['grabadores'] ?></strong></li>
          <li>Almacenamientos cargados: <strong><?= $resultado['almacenamientos'] ?></strong></li>
          <li>Escenarios de video: <strong><?= $resultado['videos'] ?></strong></li>
          <?php if ($sqlExportado): ?>
            <li>Archivo <code>sql/seed_completo.sql</code> sincronizado.</li>
          <?php endif; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" style="display:flex;gap:12px;margin-top:18px;">
      <button type="submit" class="btn-primary">Ejecutar Instalación / Seed MySQL</button>
      <a href="index.php" class="btn-secondary">Ir al Simulador</a>
    </form>
  </div>
</body>
</html>
