<?php
session_start();

// Si no hay sesión iniciada, redirigir al login
if (!isset($_SESSION["usuario"])) {
  header("Location: login.php");
  exit;
}

// Conexión a la base
require_once __DIR__ . "/conexion.php";

$mensaje = "";
$mensaje_tipo = ""; // success | error

/* ============================
   ALTA DE SOCIOS
============================ */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  // Sanitización básica
  $nombre   = trim($_POST["nombre"] ?? "");
  $apellido = trim($_POST["apellido"] ?? "");
  $dni      = trim($_POST["dni"] ?? "");
  $email    = trim($_POST["email"] ?? "");

  if ($nombre === "" || $apellido === "" || $dni === "" || $email === "") {
    $mensaje = "Todos los campos son obligatorios.";
    $mensaje_tipo = "error";
  } else {
    // Validación simple de email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $mensaje = "El email no tiene un formato válido.";
      $mensaje_tipo = "error";
    } else {
      // Insert con sentencia preparada
      $stmt = $mysqli->prepare("
        INSERT INTO socios (nombre, apellido, dni, email, estado)
        VALUES (?, ?, ?, ?, TRUE)
      ");
      if (!$stmt) {
        $mensaje = "Error al preparar la consulta: " . $mysqli->error;
        $mensaje_tipo = "error";
      } else {
        $stmt->bind_param("ssss", $nombre, $apellido, $dni, $email);
        if ($stmt->execute()) {
          $mensaje = "✅ Socio registrado correctamente (ID: " . $stmt->insert_id . ").";
          $mensaje_tipo = "success";
        } else {
          if ($mysqli->errno === 1062) {
            $mensaje = "❗ El DNI ya existe. No se puede duplicar.";
          } else {
            $mensaje = "Error al insertar: (" . $mysqli->errno . ") " . $mysqli->error;
          }
          $mensaje_tipo = "error";
        }
        $stmt->close();
      }
    }
  }
}

/* ============================
   BAJA / ALTA DE SOCIOS
============================ */

// Dar de baja (deja al socio INACTIVO)
if (isset($_GET["baja"])) {
  $id_baja = (int) $_GET["baja"];
  if ($id_baja > 0) {
    $stmt = $mysqli->prepare("UPDATE socios SET estado = 0 WHERE id_socio = ?");
    if ($stmt) {
      $stmt->bind_param("i", $id_baja);
      $stmt->execute();
      if ($stmt->affected_rows > 0) {
        $mensaje = "Socio dado de baja correctamente.";
        $mensaje_tipo = "success";
      } else {
        $mensaje = "No se pudo dar de baja al socio (¿no existe?).";
        $mensaje_tipo = "error";
      }
      $stmt->close();
    } else {
      $mensaje = "Error al preparar la baja: " . $mysqli->error;
      $mensaje_tipo = "error";
    }
  }
}

// Reactivar socio
if (isset($_GET["alta"])) {
  $id_alta = (int) $_GET["alta"];
  if ($id_alta > 0) {
    $stmt = $mysqli->prepare("UPDATE socios SET estado = 1 WHERE id_socio = ?");
    if ($stmt) {
      $stmt->bind_param("i", $id_alta);
      $stmt->execute();
      if ($stmt->affected_rows > 0) {
        $mensaje = "Socio reactivado correctamente.";
        $mensaje_tipo = "success";
      } else {
        $mensaje = "No se pudo reactivar al socio (¿no existe?).";
        $mensaje_tipo = "error";
      }
      $stmt->close();
    } else {
      $mensaje = "Error al preparar la reactivación: " . $mysqli->error;
      $mensaje_tipo = "error";
    }
  }
}

/* ============================
   ELIMINACIÓN DEFINITIVA
============================ */
if (isset($_GET["del"])) {
  $id_del = (int) $_GET["del"];
  if ($id_del > 0) {

    // Verificar si tiene préstamos activos
    $check = $mysqli->prepare("
      SELECT COUNT(*) 
      FROM prestamos 
      WHERE id_socio = ? AND devuelto = 0
    ");
    $check->bind_param("i", $id_del);
    $check->execute();
    $check->bind_result($tienePrestamos);
    $check->fetch();
    $check->close();

    if ($tienePrestamos > 0) {
      $mensaje = "❗ No se puede eliminar el socio: tiene préstamos activos.";
      $mensaje_tipo = "error";
    } else {
      // Eliminar realmente
      $del = $mysqli->prepare("DELETE FROM socios WHERE id_socio = ?");
      $del->bind_param("i", $id_del);
      $del->execute();

      if ($del->affected_rows > 0) {
        $mensaje = "🗑️ Socio eliminado definitivamente.";
        $mensaje_tipo = "success";
      } else {
        $mensaje = "❗ No se pudo eliminar (¿ya fue eliminado?).";
        $mensaje_tipo = "error";
      }
      $del->close();
    }
  }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registrar Socio</title>
  <link rel="stylesheet" href="estilos/main.css">

  <style>
    /* Fuerza a que los botones de acciones tengan el mismo tamaño */
    .boton54 {
      width: 100px !important;         /* todos con el mismo ancho */
      display: inline-block !important;
      text-align: center !important;
      padding: 6px 0 !important;       /* mismo alto */
      font-size: 13px !important;
      box-sizing: border-box;
      margin-right: 4px;
    }
  </style>
</head>
<body>
<header><h1>Registrar Socio</h1></header>
<main class="contenedor">

  <!-- Mensaje de resultado -->
  <?php if ($mensaje): ?>
    <div class="alert <?php echo htmlspecialchars($mensaje_tipo); ?>">
      <?php echo htmlspecialchars($mensaje); ?>
    </div>
  <?php endif; ?>

  <!-- Formulario de registro -->
  <form method="post" autocomplete="off">
    <label>Nombre</label>
    <input type="text" name="nombre" required>

    <label>Apellido</label>
    <input type="text" name="apellido" required>

    <label>DNI</label>
    <input type="text" name="dni" required>

    <label>Email</label>
    <input type="email" name="email" required>

    <button type="submit">Registrar</button>
  </form>

  <p style="margin-top:16px;">
    <a class="boton secundario" href="index.php">⏎ Volver al inicio</a> |
    <a class="boton" href="logout.php">🚪 Cerrar sesión</a>
  </p>

  <hr style="margin:30px 0;">

  <h3>Últimos 10 socios cargados</h3>
  <div class="tabla">
    <div class="fila cabecera">
      <div>ID</div>
      <div>Nombre</div>
      <div>Apellido</div>
      <div>DNI</div>
      <div>Email</div>
      <div>Estado</div>
      <div>Acciones</div>
    </div>
    <?php
      $res = $mysqli->query("
        SELECT id_socio, nombre, apellido, dni, email, estado 
        FROM socios 
        ORDER BY id_socio DESC 
        LIMIT 10
      ");
      if ($res) {
        while ($row = $res->fetch_assoc()) {
          ?>
          <div class="fila">
            <div><?php echo htmlspecialchars($row["id_socio"]); ?></div>
            <div><?php echo htmlspecialchars($row["nombre"]); ?></div>
            <div><?php echo htmlspecialchars($row["apellido"]); ?></div>
            <div><?php echo htmlspecialchars($row["dni"]); ?></div>
            <div><?php echo htmlspecialchars($row["email"]); ?></div>
            <div><?php echo $row["estado"] ? "Activo" : "Inactivo"; ?></div>
            <div>
              <?php if ($row["estado"]): ?>
                <a
                  class="boton boton54"
                  href="?baja=<?php echo $row["id_socio"]; ?>"
                  onclick="return confirm('¿Dar de baja este socio?');"
                >
                  Baja
                </a>
              <?php else: ?>
                <a
                  class="boton boton54"
                  href="?alta=<?php echo $row["id_socio"]; ?>"
                  onclick="return confirm('¿Reactivar a este socio?');"
                >
                  Reactivar
                </a>
              <?php endif; ?>

              <a
                class="boton secundario boton54"
                href="?del=<?php echo $row["id_socio"]; ?>"
                onclick="return confirm('❗ ESTA ACCIÓN ES PERMANENTE.\n¿Eliminar socio definitivamente?');"
              >
                Eliminar
              </a>
            </div>
          </div>
          <?php
        }
        $res->free();
      } else {
        echo "<p>No fue posible consultar la tabla socios.</p>";
      }
    ?>
  </div>
</main>
</body>
</html>
