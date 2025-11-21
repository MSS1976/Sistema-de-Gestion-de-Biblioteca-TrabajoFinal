<?php
session_start();
if (!isset($_SESSION["usuario"])) { header("Location: login.php"); exit; }
require_once __DIR__ . "/conexion.php";
$msg=""; $tipo="";
if ($_SERVER["REQUEST_METHOD"]==="POST" && ($_POST["accion"] ?? "")==="crear") {
  $titulo = trim($_POST["titulo"] ?? "");
  $id_autor = (int)($_POST["id_autor"] ?? 0);
  $anio = ($_POST["anio_publicacion"] ?? "");
  $genero = trim($_POST["genero"] ?? "");
  $cant = (int)($_POST["cantidad"] ?? 1);
  if ($titulo==="" || $id_autor<=0) { $msg="Título y autor son obligatorios"; $tipo="error"; }
  else {
    $stmt = $mysqli->prepare("INSERT INTO libros (titulo, id_autor, anio_publicacion, cantidad, disponible, genero) VALUES (?,?,?,?,1,?)");
    $anioVal = ($anio === "" ? NULL : $anio);
    $stmt->bind_param("siiss", $titulo, $id_autor, $anioVal, $cant, $genero);
    $ok=$stmt->execute(); $stmt->close();
    $msg = $ok ? "Libro agregado" : "Error: ".$mysqli->error; $tipo=$ok?"success":"error";
  }
}
if (($_GET["del"] ?? "")!=="") {
  $id=(int)$_GET["del"]; $mysqli->query("DELETE FROM libros WHERE id_libro=".$id);
  $msg = ($mysqli->affected_rows>0) ? "Libro eliminado" : "No se pudo eliminar (¿tiene préstamos?)";
  $tipo = ($mysqli->affected_rows>0) ? "success":"error";
}
$autores = $mysqli->query("SELECT id_autor, nombre FROM autores ORDER BY nombre");
$lista = $mysqli->query("
  SELECT l.id_libro, l.titulo, a.nombre AS autor, l.genero, l.anio_publicacion, l.cantidad
  FROM libros l LEFT JOIN autores a ON a.id_autor=l.id_autor
  ORDER BY l.id_libro DESC LIMIT 200
");
?>
<!DOCTYPE html><html lang="es"><head>
<meta charset="utf-8"><title>Libros</title>
<link rel="stylesheet" href="estilos/main.css">
</head><body>
<header><h1>Libros</h1></header>
<main class="contenedor">
<?php if($msg): ?><div class="alert <?php echo $tipo; ?>"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
<form method="post" autocomplete="off">
  <input type="hidden" name="accion" value="crear">
  <label>Título</label><input name="titulo" required>
  <label>Autor</label>
  <select name="id_autor" required>
    <option value="">-- Seleccionar --</option>
    <?php while($au = $autores->fetch_assoc()): ?>
      <option value="<?php echo $au["id_autor"]; ?>"><?php echo htmlspecialchars($au["nombre"]);?></option>
    <?php endwhile; $autores->free(); ?>
  </select>
  <label>Año publicación</label><input type="number" name="anio_publicacion" min="0">
  <label>Género</label><input name="genero">
  <label>Cantidad</label><input type="number" name="cantidad" min="0" value="1">
  <button type="submit">Agregar libro</button>
</form>
<hr><h3>Listado</h3>
<div class="tabla">
  <div class="fila cabecera"><div>ID</div><div>Título</div><div>Autor</div><div>Género</div><div>Año</div><div>Cantidad</div><div>Acciones</div></div>
  <?php while($l = $lista->fetch_assoc()): ?>
    <div class="fila">
      <div><?php echo $l["id_libro"];?></div>
      <div><?php echo htmlspecialchars($l["titulo"]);?></div>
      <div><?php echo htmlspecialchars($l["autor"] ?? '—');?></div>
      <div><?php echo htmlspecialchars($l["genero"]);?></div>
      <div><?php echo htmlspecialchars($l["anio_publicacion"]);?></div>
      <div><?php echo htmlspecialchars($l["cantidad"]);?></div>
      <div><a class="boton" href="?del=<?php echo $l["id_libro"];?>" onclick="return confirm('¿Eliminar libro?');">Eliminar</a></div>
    </div>
  <?php endwhile; $lista->free(); ?>
</div>
<p style="margin-top:12px;"><a class="boton secundario" href="index.php">⏎ Volver</a></p>
</main></body></html>
