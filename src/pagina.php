<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Campeonato.php';

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
$_SESSION['token'] ??= bin2hex(random_bytes(16));

function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function campoToken(): string
{
    return '<input type="hidden" name="token" value="' . e($_SESSION['token']) . '">';
}

function topo(string $titulo): void
{
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> | Gerenciador de Truco</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="estilo.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark mesa mb-4">
  <div class="container">
    <a class="navbar-brand" href="index.php">♣ Gerenciador de Truco</a>
    <a class="link-light" href="regras.php">Regras</a>
  </div>
</nav>
<main class="container pb-5">
  <?php if ($aviso): ?><div class="alert alert-warning" role="alert"><?= e($aviso) ?></div><?php endif; ?>
    <?php
}

function rodape(): void
{
    echo "</main>\n</body>\n</html>\n";
}

function nomeDaFase(int $partidas): string
{
    return [1 => 'Final', 2 => 'Semifinal', 4 => 'Quartas de final', 8 => 'Oitavas de final'][$partidas]
        ?? "Fase com $partidas partidas";
}
