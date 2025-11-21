<?php
$host = "127.0.0.1";
$usuario = "root";
$contrasena = "";
$baseDatos = "biblioteca";
$puerto = 3306;
$mysqli = new mysqli($host, $usuario, $contrasena, $baseDatos, $puerto);
if ($mysqli->connect_error) { die("Error de conexión: " . $mysqli->connect_error); }
$mysqli->set_charset("utf8mb4");
?>