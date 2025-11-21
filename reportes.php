<?php
session_start();
if (!isset($_SESSION["usuario"])) {
  header("Location: login.php");
  exit;
}

require_once __DIR__ . "/conexion.php";

// Fechas para filtro de préstamos (también se usan para exportar)
$hoy   = date('Y-m-d');
$desde = $_GET["desde"] ?? date('Y-m-01'); // primer día del mes actual
$hasta = $_GET["hasta"] ?? $hoy;

// Validación simple de fechas
if ($desde > $hasta) {
  $tmp   = $desde;
  $desde = $hasta;
  $hasta = $tmp;
}

/* ========= EXPORTAR A EXCEL (CSV) PRESTAMOS ENTRE FECHAS ========= */
if (isset($_GET["export"]) && $_GET["export"] === "prestamos") {

  // Volvemos a hacer la misma consulta de "Prestamos entre fechas"
  $stmtExp = $mysqli->prepare("
    SELECT 
      p.id_prestamo,
      s.apellido,
      s.nombre,
      l.titulo,
      p.fecha_prestamo,
      p.fecha_devolucion,
      p.devuelto
    FROM prestamos p
    JOIN socios s ON s.id_socio = p.id_socio
    JOIN libros l ON l.id_libro = p.id_libro
    WHERE p.fecha_prestamo BETWEEN ? AND ?
    ORDER BY p.fecha_prestamo DESC, p.id_prestamo DESC
  ");
  $stmtExp->bind_param("ss", $desde, $hasta);
  $stmtExp->execute();
  $resExp = $stmtExp->get_result();

  // Encabezados para que el navegador descargue un CSV
  $filename = "prestamos_{$desde}_{$hasta}.csv";
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="'.$filename.'"');

  // Salida directa a la respuesta
  $out = fopen('php://output', 'w');

  // Cabecera de columnas
  fputcsv($out, [
    'ID Prestamo',
    'Socio',
    'Libro',
    'Fecha prestamo',
    'Fecha devolucion',
    'Estado'
  ], ';'); // uso ; por si hay comas en los textos

  // Filas de datos
  while ($p = $resExp->fetch_assoc()) {
    $estado = $p["devuelto"] ? "Devuelto" : "Activo";
    $socio  = $p["apellido"].", ".$p["nombre"];

    fputcsv($out, [
      $p["id_prestamo"],
      $socio,
      $p["titulo"],
      $p["fecha_prestamo"],
      $p["fecha_devolucion"],
      $estado
    ], ';');
  }

  fclose($out);
  $resExp->free();
  $stmtExp->close();
  exit; 
}

/* ============================
   RESÚMENES GENERALES
============================ */

// Total de socios activos
$res = $mysqli->query("SELECT COUNT(*) AS total FROM socios WHERE estado=1");
$row = $res->fetch_assoc();
$totalSociosActivos = (int)$row["total"];
$res->free();

// Total de ejemplares de libros
$res = $mysqli->query("SELECT COALESCE(SUM(cantidad),0) AS total FROM libros");
$row = $res->fetch_assoc();
$totalEjemplares = (int)$row["total"];
$res->free();

// Préstamos activos
$res = $mysqli->query("SELECT COUNT(*) AS total FROM prestamos WHERE devuelto=0");
$row = $res->fetch_assoc();
$totalPrestamosActivos = (int)$row["total"];
$res->free();

// Préstamos en el rango de fechas
$stmt = $mysqli->prepare("
  SELECT COUNT(*) AS total 
  FROM prestamos 
  WHERE fecha_prestamo BETWEEN ? AND ?
");
$stmt->bind_param("ss", $desde, $hasta);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$totalPrestamosPeriodo = (int)$row["total"];
$res->free();
$stmt->close();

/* ============================
   DETALLE DE PRÉSTAMOS ENTRE FECHAS
============================ */
$stmt = $mysqli->prepare("
  SELECT 
    p.id_prestamo,
    s.apellido,
    s.nombre,
    l.titulo,
    p.fecha_prestamo,
    p.fecha_devolucion,
    p.devuelto
  FROM prestamos p
  JOIN socios s ON s.id_socio = p.id_socio
  JOIN libros l ON l.id_libro = p.id_libro
  WHERE p.fecha_prestamo BETWEEN ? AND ?
  ORDER BY p.fecha_prestamo DESC, p.id_prestamo DESC
  LIMIT 200
");
$stmt->bind_param("ss", $desde, $hasta);
$stmt->execute();
$prestamosPeriodo = $stmt->get_result();

/* ============================
   TOP 10 LIBROS MÁS PRESTADOS
============================ */
$resTop = $mysqli->query("
  SELECT 
    l.titulo,
    COUNT(*) AS total_prestamos
  FROM prestamos p
  JOIN libros l ON l.id_libro = p.id_libro
  GROUP BY p.id_libro
  ORDER BY total_prestamos DESC
  LIMIT 10
");

/* ============================
   TOP 10 SOCIOS CON MÁS PRÉSTAMOS
============================ */
$resSociosTop = $mysqli->query("
  SELECT 
    s.apellido,
    s.nombre,
    COUNT(*) AS total_prestamos
  FROM prestamos p
  JOIN socios s ON s.id_socio = p.id_socio
  GROUP BY p.id_socio
  ORDER BY total_prestamos DESC
  LIMIT 10
");

/* ============================
   PRÉSTAMOS VENCIDOS (más de 30 días sin devolver)
============================ */
$resVencidos = $mysqli->query("
  SELECT 
    p.id_prestamo,
    s.apellido,
    s.nombre,
    l.titulo,
    p.fecha_prestamo
  FROM prestamos p
  JOIN socios s ON s.id_socio = p.id_socio
  JOIN libros l ON l.id_libro = p.id_libro
  WHERE p.devuelto = 0
    AND p.fecha_prestamo < DATE_SUB(CURDATE(), INTERVAL 30 DAY)
  ORDER BY p.fecha_prestamo ASC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Reportes - Sistema de Biblioteca</title>
  <link rel="stylesheet" href="estilos/main.css">
  <style>
    /* Tarjetas de resumen rápidas */
    .resumen-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 15px;
      margin-bottom: 25px;
    }
    .card-resumen {
      background: #f9fafb;
      border-radius: 10px;
      padding: 15px;
      border: 1px solid #e5e7eb;
      text-align: center;
    }
    .card-resumen h2 {
      font-size: 14px;
      font-weight: 600;
      color: #4b5563;
      margin-bottom: 8px;
    }
    .card-resumen p {
      font-size: 22px;
      font-weight: 700;
      color: #1e40af;
    }
    .filtro-fechas {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      align-items: flex-end;
      margin-bottom: 20px;
    }
    .filtro-fechas div {
      min-width: 160px;
    }
  </style>
</head>
<body>
<header><h1>📊 Reportes de la Biblioteca</h1></header>
<main class="contenedor">

  <p>Bienvenido, <strong><?php echo htmlspecialchars($_SESSION["usuario"]); ?></strong>
    (rol: <?php echo htmlspecialchars($_SESSION["rol"]); ?>)</p>

  <hr style="margin:18px 0;">

  <!-- RESUMEN GENERAL -->
  <h2>Resumen general</h2>
  <div class="resumen-grid">
    <div class="card-resumen">
      <h2>Socios activos</h2>
      <p><?php echo $totalSociosActivos; ?></p>
    </div>
    <div class="card-resumen">
      <h2>Total de ejemplares</h2>
      <p><?php echo $totalEjemplares; ?></p>
    </div>
    <div class="card-resumen">
      <h2>Préstamos activos</h2>
      <p><?php echo $totalPrestamosActivos; ?></p>
    </div>
    <div class="card-resumen">
      <h2>Préstamos en el período</h2>
      <p><?php echo $totalPrestamosPeriodo; ?></p>
    </div>
  </div>

  <!-- FILTRO DE FECHAS -->
  <h2>Préstamos entre fechas</h2>
  <form method="get" class="filtro-fechas">
    <div>
      <label>Desde</label>
      <input type="date" name="desde" value="<?php echo htmlspecialchars($desde); ?>">
    </div>
    <div>
      <label>Hasta</label>
      <input type="date" name="hasta" value="<?php echo htmlspecialchars($hasta); ?>">
    </div>
    <div>
      <button type="submit">Aplicar filtro</button>
    </div>
  </form>

  <!-- BOTÓN EXPORTAR A EXCEL (CSV) -->
  <p style="margin-bottom: 15px;">
    <a
      class="boton"
      href="reportes.php?desde=<?php echo urlencode($desde); ?>&amp;hasta=<?php echo urlencode($hasta); ?>&amp;export=prestamos"
    >
      ⬇ Exportar préstamos a Excel
    </a>
  </p>

  <div class="tabla">
    <div class="fila cabecera">
      <div>ID</div>
      <div>Socio</div>
      <div>Libro</div>
      <div>F. Préstamo</div>
      <div>F. Devolución</div>
      <div>Estado</div>
    </div>
    <?php while($p = $prestamosPeriodo->fetch_assoc()): ?>
      <div class="fila">
        <div><?php echo $p["id_prestamo"]; ?></div>
        <div><?php echo htmlspecialchars($p["apellido"].", ".$p["nombre"]); ?></div>
        <div><?php echo htmlspecialchars($p["titulo"]); ?></div>
        <div><?php echo htmlspecialchars($p["fecha_prestamo"]); ?></div>
        <div><?php echo htmlspecialchars($p["fecha_devolucion"]); ?></div>
        <div>
          <?php echo $p["devuelto"] ? "Devuelto" : "Activo"; ?>
        </div>
      </div>
    <?php endwhile; $prestamosPeriodo->free(); ?>
  </div>

  <hr style="margin:30px 0;">

  <!-- TOP 10 LIBROS MÁS PRESTADOS -->
  <h2>Top 10 libros más prestados</h2>
  <div class="tabla">
    <div class="fila cabecera">
      <div>#</div>
      <div>Título</div>
      <div>Cantidad de préstamos</div>
    </div>
    <?php
      $pos = 1;
      while($t = $resTop->fetch_assoc()):
    ?>
      <div class="fila">
        <div><?php echo $pos++; ?></div>
        <div><?php echo htmlspecialchars($t["titulo"]); ?></div>
        <div><?php echo (int)$t["total_prestamos"]; ?></div>
      </div>
    <?php endwhile; $resTop->free(); ?>
  </div>

  <hr style="margin:30px 0;">

  <!-- TOP 10 SOCIOS CON MÁS PRÉSTAMOS -->
  <h2>Top 10 socios con más préstamos</h2>
  <div class="tabla">
    <div class="fila cabecera">
      <div>#</div>
      <div>Socio</div>
      <div>Cantidad de préstamos</div>
    </div>
    <?php
      $posS = 1;
      while($s = $resSociosTop->fetch_assoc()):
    ?>
      <div class="fila">
        <div><?php echo $posS++; ?></div>
        <div><?php echo htmlspecialchars($s["apellido"].", ".$s["nombre"]); ?></div>
        <div><?php echo (int)$s["total_prestamos"]; ?></div>
      </div>
    <?php endwhile; $resSociosTop->free(); ?>
  </div>

  <hr style="margin:30px 0;">

  <!-- PRÉSTAMOS VENCIDOS -->
  <h2>Préstamos vencidos (más de 30 días sin devolución)</h2>
  <div class="tabla">
    <div class="fila cabecera">
      <div>ID</div>
      <div>Socio</div>
      <div>Libro</div>
      <div>Fecha préstamo</div>
    </div>
    <?php if ($resVencidos && $resVencidos->num_rows > 0): ?>
      <?php while($v = $resVencidos->fetch_assoc()): ?>
        <div class="fila">
          <div><?php echo $v["id_prestamo"]; ?></div>
          <div><?php echo htmlspecialchars($v["apellido"].", ".$v["nombre"]); ?></div>
          <div><?php echo htmlspecialchars($v["titulo"]); ?></div>
          <div><?php echo htmlspecialchars($v["fecha_prestamo"]); ?></div>
        </div>
      <?php endwhile; $resVencidos->free(); ?>
    <?php else: ?>
      <div class="fila">
        <div colspan="4">No hay préstamos vencidos según la regla actual.</div>
      </div>
    <?php endif; ?>
  </div>

  <p style="margin-top:20px;">
    <a class="boton secundario" href="index.php">⏎ Volver al inicio</a>
  </p>

</main>
</body>
</html>
