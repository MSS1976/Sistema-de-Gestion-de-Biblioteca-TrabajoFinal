<?php
session_start();
if (isset($_SESSION["usuario"])) { header("Location: index.php"); exit; }
?>
<!DOCTYPE html><html lang="es"><head>
<meta charset="UTF-8"><title>Login - Sistema de Biblioteca</title>
<link rel="stylesheet" href="estilos/main.css">
</head><body>
<header><h1>Acceso al Sistema</h1></header>
<main class="contenedor">
  <form action="validar_login.php" method="post" class="formulario" autocomplete="off">
    <label>Usuario</label><input type="text" name="usuario" required>
    <label>Contraseña</label><input type="password" name="password" required>
    <button type="submit">Entrar</button>
  </form>
  
</main></body></html>
