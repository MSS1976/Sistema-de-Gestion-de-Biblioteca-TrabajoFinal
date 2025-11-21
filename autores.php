<?php
session_start();
if (!isset($_SESSION["usuario"])) { header("Location: login.php"); exit; }
require_once __DIR__ . "/conexion.php";
$msg=""; $tipo="";
if ($_SERVER["REQUEST_METHOD"]==="POST" && ($_POST["accion"] ?? "")==="crear") {
  $nombre = trim($_POST["nombre"] ?? ""); $nac = trim($_POST["nacionalidad"] ?? "");
  if ($nombre==="") { $msg="El nombre es obligatorio"; $tipo="error"; }
  else {
    $stmt=$mysqli->prepare("INSERT INTO autores (nombre, nacionalidad) VALUES (?, ?)");
    $stmt->bind_param("ss",$nombre,$nac); $ok=$stmt->execute(); $stmt->close();
    $msg = $ok ? "Autor creado" : "Error: ".$mysqli->error; $tipo = $ok ? "success":"error";
  }
}
if (($_GET["del"] ?? "")!=="") {
  $id=(int)$_GET["del"]; $mysqli->query("DELETE FROM autores WHERE id_autor=".$id);
  $msg = ($mysqli->affected_rows>0) ? "Autor eliminado" : "No se pudo eliminar (¿tiene libros asociados?)";
  $tipo = ($mysqli->affected_rows>0) ? "success":"error";
}
$lista = $mysqli->query("SELECT id_autor, nombre, nacionalidad FROM autores ORDER BY id_autor DESC LIMIT 100");
?>
<!DOCTYPE html><html lang="es"><head>
<meta charset="utf-8"><title>Autores</title>
<link rel="stylesheet" href="estilos/main.css">
</head><body>
<header><h1>Autores</h1></header>
<main class="contenedor">
<?php if($msg): ?><div class="alert <?php echo $tipo; ?>"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
<form method="post" autocomplete="off">
  <input type="hidden" name="accion" value="crear">
  <label>Nombre</label><input name="nombre" required>
  <label>Nacionalidad</label><input name="nacionalidad">
  <button type="submit">Agregar autor</button>
</form>
<hr><h3>Listado</h3>
<div class="tabla">
  <div class="fila cabecera"><div>ID</div><div>Nombre</div><div>Nacionalidad</div><div>Acciones</div></div>
  <?php while($a = $lista->fetch_assoc()): ?>
    <div class="fila">
      <div><?php echo $a["id_autor"];?></div>
      <div><?php echo htmlspecialchars($a["nombre"]);?></div>
      <div><?php echo htmlspecialchars($a["nacionalidad"]);?></div>
      <div><a class="boton" href="?del=<?php echo $a["id_autor"];?>" onclick="return confirm('¿Eliminar autor?');">Eliminar</a></div>
    </div>
  <?php endwhile; $lista->free(); ?>
</div>
<p style="margin-top:12px;"><a class="boton secundario" href="index.php">⏎ Volver</a></p>
</main></body></html>
