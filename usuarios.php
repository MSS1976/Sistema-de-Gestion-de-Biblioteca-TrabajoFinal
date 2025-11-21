<?php
session_start();
if (!isset($_SESSION["usuario"])) { 
  header("Location: login.php"); 
  exit; 
}
if (($_SESSION["rol"] ?? '') !== 'admin') { 
  echo "Sin permisos."; 
  exit; 
}

require_once __DIR__ . "/conexion.php";

$msg = "";
$tipo = "";

/* ============================
   ALTA DE USUARIOS
============================ */
if ($_SERVER["REQUEST_METHOD"]==="POST") {
  $user = trim($_POST["usuario"] ?? "");
  $pass = trim($_POST["password"] ?? "");
  $rol  = ($_POST["rol"] ?? "operador") === 'admin' ? 'admin' : 'operador';

  if ($user==="" || $pass==="") {
    $msg  = "Complete usuario y contraseña";
    $tipo = "error";
  } else {
    $stmt = $mysqli->prepare("INSERT INTO usuarios (usuario, password, rol) VALUES (?, MD5(?), ?)");
    $stmt->bind_param("sss", $user, $pass, $rol);
    if ($stmt->execute()) {
      $msg  = "Usuario creado";
      $tipo = "success";
    } else {
      $msg  = $mysqli->errno===1062 ? "Usuario ya existe" : "Error: ".$mysqli->error;
      $tipo = "error";
    }
    $stmt->close();
  }
}

/* ============================
   ELIMINAR USUARIO
============================ */
if (isset($_GET["del"])) {
  $id_del = (int) $_GET["del"];

  if ($id_del <= 0) {
    $msg  = "ID de usuario no válido.";
    $tipo = "error";
  } else {
    // Opcional: evitar que un admin se elimine a sí mismo
    if (isset($_SESSION["id_usuario"]) && $id_del === (int)$_SESSION["id_usuario"]) {
      $msg  = "No puede eliminar su propio usuario mientras está logueado.";
      $tipo = "error";
    } else {
      $stmt = $mysqli->prepare("DELETE FROM usuarios WHERE id_usuario=?");
      if ($stmt) {
        $stmt->bind_param("i", $id_del);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
          $msg  = "Usuario eliminado correctamente.";
          $tipo = "success";
        } else {
          $msg  = "No se encontró el usuario o no se pudo eliminar.";
          $tipo = "error";
        }
        $stmt->close();
      } else {
        $msg  = "Error al preparar la eliminación: " . $mysqli->error;
        $tipo = "error";
      }
    }
  }
}

/* ============================
   LISTADO
============================ */
$lista = $mysqli->query("SELECT id_usuario, usuario, rol FROM usuarios ORDER BY id_usuario DESC LIMIT 50");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Usuarios</title>
  <link rel="stylesheet" href="estilos/main.css">
</head>
<body>
<header><h1>Usuarios (solo admin)</h1></header>
<main class="contenedor">

  <?php if($msg): ?>
    <div class="alert <?php echo htmlspecialchars($tipo); ?>">
      <?php echo htmlspecialchars($msg); ?>
    </div>
  <?php endif; ?>

  <form method="post" autocomplete="off">
    <label>Usuario</label>
    <input name="usuario" required>

    <label>Contraseña</label>
    <input type="password" name="password" required>

    <label>Rol</label>
    <select name="rol">
      <option value="operador">Operador</option>
      <option value="admin">Admin</option>
    </select>

    <button type="submit">Crear</button>
  </form>

  <hr><h3>Últimos usuarios</h3>

  <div class="tabla">
    <div class="fila cabecera">
      <div>ID</div>
      <div>Usuario</div>
      <div>Rol</div>
      <div>Acciones</div>
    </div>
    <?php while($u = $lista->fetch_assoc()): ?>
      <div class="fila">
        <div><?php echo $u["id_usuario"];?></div>
        <div><?php echo htmlspecialchars($u["usuario"]);?></div>
        <div><?php echo htmlspecialchars($u["rol"]);?></div>
        <div>
          <a 
            class="boton secundario" 
            href="?del=<?php echo $u["id_usuario"];?>" 
            onclick="return confirm('¿Eliminar este usuario?');"
          >
            Eliminar
          </a>
        </div>
      </div>
    <?php endwhile; $lista->free(); ?>
  </div>

  <p style="margin-top:16px;">
    <a class="boton secundario" href="index.php">⏎ Volver</a>
  </p>

</main>
</body>
</html>
