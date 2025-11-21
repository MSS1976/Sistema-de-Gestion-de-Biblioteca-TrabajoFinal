<?php
session_start();
if (!isset($_SESSION["usuario"])) { header("Location: login.php"); exit; }
require_once __DIR__ . "/conexion.php";
$msg=""; $tipo="";
if ($_SERVER["REQUEST_METHOD"]==="POST" && ($_POST["accion"] ?? "")==="prestar") {
  $id_socio = (int)($_POST["id_socio"] ?? 0);
  $id_libro = (int)($_POST["id_libro"] ?? 0);
  $f_prest  = $_POST["fecha_prestamo"] ?? date('Y-m-d');
  $f_dev    = $_POST["fecha_devolucion"] ?? NULL;
  if ($id_socio<=0 || $id_libro<=0) { $msg="Seleccione socio y libro"; $tipo="error"; }
  else {
    $st = $mysqli->prepare("SELECT cantidad FROM libros WHERE id_libro=?");
    $st->bind_param("i",$id_libro); $st->execute(); $st->bind_result($cant); $st->fetch(); $st->close();
    if ((int)$cant <= 0) { $msg="No hay ejemplares disponibles"; $tipo="error"; }
    else {
      $mysqli->begin_transaction();
      try {
        $stmt = $mysqli->prepare("INSERT INTO prestamos (id_socio, id_libro, fecha_prestamo, fecha_devolucion, devuelto) VALUES (?,?,?,?,0)");
        $stmt->bind_param("iiss", $id_socio, $id_libro, $f_prest, $f_dev);
        if (!$stmt->execute()) throw new Exception($stmt->error);
        $stmt->close();
        $upd = $mysqli->prepare("UPDATE libros SET cantidad=cantidad-1 WHERE id_libro=?");
        $upd->bind_param("i",$id_libro);
        if (!$upd->execute()) throw new Exception($upd->error);
        $upd->close();
        $mysqli->commit(); $msg="Préstamo registrado"; $tipo="success";
      } catch (Exception $e) { $mysqli->rollback(); $msg="Error al registrar préstamo: ".$e->getMessage(); $tipo="error"; }
    }
  }
}
if (($_GET["dev"] ?? "")!=="") {
  $id_p = (int)$_GET["dev"];
  $q = $mysqli->prepare("SELECT id_libro, devuelto FROM prestamos WHERE id_prestamo=?");
  $q->bind_param("i",$id_p); $q->execute(); $q->bind_result($libroDev, $flagDev); $q->fetch(); $q->close();
  if ($flagDev) { $msg="Ese préstamo ya fue devuelto"; $tipo="error"; }
  else {
    $mysqli->begin_transaction();
    try {
      $up = $mysqli->prepare("UPDATE prestamos SET devuelto=1 WHERE id_prestamo=?");
      $up->bind_param("i",$id_p);
      if (!$up->execute()) throw new Exception($up->error);
      $up->close();
      $inc = $mysqli->prepare("UPDATE libros SET cantidad=cantidad+1 WHERE id_libro=?");
      $inc->bind_param("i",$libroDev);
      if (!$inc->execute()) throw new Exception($inc->error);
      $inc->close();
      $mysqli->commit(); $msg="Devolución registrada"; $tipo="success";
    } catch (Exception $e) { $mysqli->rollback(); $msg="Error al registrar devolución: ".$e->getMessage(); $tipo="error"; }
  }
}
$socios = $mysqli->query("SELECT id_socio, CONCAT(apellido, ', ', nombre) AS nom FROM socios WHERE estado=1 ORDER BY apellido, nombre");
$libros = $mysqli->query("SELECT id_libro, titulo FROM libros WHERE cantidad>0 ORDER BY titulo");
$activos = $mysqli->query("
  SELECT p.id_prestamo, s.apellido, s.nombre, l.titulo, p.fecha_prestamo, p.fecha_devolucion
  FROM prestamos p
  JOIN socios s ON s.id_socio=p.id_socio
  JOIN libros l ON l.id_libro=p.id_libro
  WHERE p.devuelto=0
  ORDER BY p.id_prestamo DESC
");
$hist = $mysqli->query("
  SELECT p.id_prestamo, s.apellido, s.nombre, l.titulo, p.fecha_prestamo, p.fecha_devolucion
  FROM prestamos p
  JOIN socios s ON s.id_socio=p.id_socio
  JOIN libros l ON l.id_libro=p.id_libro
  WHERE p.devuelto=1
  ORDER BY p.id_prestamo DESC
  LIMIT 50
");
?>
<!DOCTYPE html><html lang="es"><head>
<meta charset="utf-8"><title>Préstamos</title>
<link rel="stylesheet" href="estilos/main.css">
</head><body>
<header><h1>Préstamos</h1></header>
<main class="contenedor">
<?php if($msg): ?><div class="alert <?php echo $tipo; ?>"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
<form method="post" autocomplete="off">
  <input type="hidden" name="accion" value="prestar">
  <label>Socio</label>
  <select name="id_socio" required>
    <option value="">-- Seleccionar --</option>
    <?php while($s = $socios->fetch_assoc()): ?>
      <option value="<?php echo $s["id_socio"]; ?>"><?php echo htmlspecialchars($s["nom"]);?></option>
    <?php endwhile; $socios->free(); ?>
  </select>
  <label>Libro</label>
  <select name="id_libro" required>
    <option value="">-- Seleccionar --</option>
    <?php while($l = $libros->fetch_assoc()): ?>
      <option value="<?php echo $l["id_libro"]; ?>"><?php echo htmlspecialchars($l["titulo"]);?></option>
    <?php endwhile; $libros->free(); ?>
  </select>
  <label>Fecha préstamo</label><input type="date" name="fecha_prestamo" value="<?php echo date('Y-m-d'); ?>">
  <label>Fecha devolución (estimada)</label><input type="date" name="fecha_devolucion">
  <button type="submit">Registrar préstamo</button>
</form>
<hr><h3>Préstamos activos</h3>
<div class="tabla">
  <div class="fila cabecera"><div>ID</div><div>Socio</div><div>Libro</div><div>F. Préstamo</div><div>F. Devolución</div><div>Acciones</div></div>
  <?php while($p = $activos->fetch_assoc()): ?>
    <div class="fila">
      <div><?php echo $p["id_prestamo"];?></div>
      <div><?php echo htmlspecialchars($p["apellido"].", ".$p["nombre"]);?></div>
      <div><?php echo htmlspecialchars($p["titulo"]);?></div>
      <div><?php echo htmlspecialchars($p["fecha_prestamo"]);?></div>
      <div><?php echo htmlspecialchars($p["fecha_devolucion"]);?></div>
      <div><a class="boton" href="?dev=<?php echo $p["id_prestamo"];?>" onclick="return confirm('¿Registrar devolución?');">Devolver</a></div>
    </div>
  <?php endwhile; $activos->free(); ?>
</div>
<hr><h3>Historial (últimos 50 devueltos)</h3>
<div class="tabla">
  <div class="fila cabecera"><div>ID</div><div>Socio</div><div>Libro</div><div>F. Préstamo</div><div>F. Devolución</div></div>
  <?php while($h = $hist->fetch_assoc()): ?>
    <div class="fila">
      <div><?php echo $h["id_prestamo"];?></div>
      <div><?php echo htmlspecialchars($h["apellido"].", ".$h["nombre"]);?></div>
      <div><?php echo htmlspecialchars($h["titulo"]);?></div>
      <div><?php echo htmlspecialchars($h["fecha_prestamo"]);?></div>
      <div><?php echo htmlspecialchars($h["fecha_devolucion"]);?></div>
    </div>
  <?php endwhile; $hist->free(); ?>
</div>
<p style="margin-top:12px;"><a class="boton secundario" href="index.php">⏎ Volver</a></p>
</main></body></html>
