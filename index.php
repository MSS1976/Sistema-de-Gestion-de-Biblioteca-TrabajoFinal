<?php
session_start();
if (!isset($_SESSION["usuario"])) { 
  header("Location: login.php"); 
  exit; 
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Sistema de Gestión de Biblioteca</title>
  <link rel="stylesheet" href="estilos/main.css">
  <style>
    /* Estilos específicos del dashboard de inicio */
    .dashboard {
      display: grid;
      grid-template-columns: minmax(0, 2fr) minmax(0, 3fr);
      gap: 20px;
      margin-top: 20px;
    }
    @media (max-width: 800px) {
      .dashboard {
        grid-template-columns: 1fr;
      }
    }
    .panel {
      background: #f9fafb;
      border-radius: 10px;
      padding: 20px;
      border: 1px solid #e5e7eb;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }
    .panel h2 {
      margin-top: 0;
      margin-bottom: 10px;
      font-size: 18px;
      color: #1f2933;
    }
    .panel p {
      margin-top: 0;
      color: #4b5563;
      line-height: 1.4;
    }
    .menu-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
      gap: 12px;
      margin-top: 10px;
    }
    .tag-rol {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: #e0f2fe;
      color: #075985;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 500;
    }
    .tag-rol span {
      font-size: 14px;
    }
    .texto-secundario {
      font-size: 14px;
      color: #6b7280;
      margin-top: 6px;
    }
  </style>
</head>
<body>
<header>
  <h1>Sistema de Gestión de Biblioteca</h1>
</header>

<main class="contenedor">

  <section class="dashboard">
    <!-- Panel de bienvenida / usuario -->
    <div class="panel">
      <h2>Bienvenido/a</h2>
      <p>
        <strong><?php echo htmlspecialchars($_SESSION["usuario"]); ?></strong>
      </p>
      <p class="texto-secundario">
        Estás ingresando con el rol:
        <span class="tag-rol">
          <span>●</span>
          <?php echo htmlspecialchars($_SESSION["rol"]); ?>
        </span>
      </p>
      <p class="texto-secundario">
        Desde este panel podés acceder rápidamente a la gestión de socios,
        libros, autores, préstamos y reportes del sistema.
      </p>
    </div>

    <!-- Panel de accesos rápidos -->
    <div class="panel">
      <h2>Accesos rápidos</h2>
      <div class="menu-grid">
        <a class="boton" href="socios.php">👤 Socios</a>
        <a class="boton" href="autores.php">📙 Autores</a>
        <a class="boton" href="libros.php">📗 Libros</a>
        <a class="boton" href="prestamos.php">📕 Préstamos</a>
        <a class="boton" href="reportes.php">📊 Reportes</a>
        <?php if (($_SESSION["rol"] ?? '') === 'admin'): ?>
          <a class="boton" href="usuarios.php">🛠️ Usuarios</a>
        <?php endif; ?>
        <a class="boton secundario" href="logout.php">🚪 Cerrar sesión</a>
      </div>
    </div>
  </section>

</main>
</body>
</html>

