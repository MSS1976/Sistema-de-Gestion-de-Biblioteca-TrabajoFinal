<?php
session_start();
require_once __DIR__ . "/conexion.php";
$usuario  = trim($_POST["usuario"] ?? "");
$password = trim($_POST["password"] ?? "");
if ($usuario === "" || $password === "") {
  echo "<script>alert('Complete usuario y contraseña');window.location='login.php';</script>"; exit;
}
$stmt = $mysqli->prepare("SELECT id_usuario, usuario, rol FROM usuarios WHERE usuario=? AND password=MD5(?) LIMIT 1");
$stmt->bind_param("ss", $usuario, $password);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
  $_SESSION["usuario"] = $row["usuario"];
  $_SESSION["rol"] = $row["rol"];
  $_SESSION["id_usuario"] = (int)$row["id_usuario"];
  header("Location: index.php"); exit;
} else {
  echo "<script>alert('Usuario o contraseña inválidos');window.location='login.php';</script>"; exit;
}
