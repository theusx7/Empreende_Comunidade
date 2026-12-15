<?php
require_once __DIR__ . '/../config/config.php';
exigir_admin();
$pagina = $pagina ?? '';
$itens = [
    'painel'        => ['index.php', 'speedometer2', 'Painel'],
    'participantes' => ['participantes.php', 'people', 'Participantes'],
    'negocios'      => ['negocios.php', 'shop', 'Negócios'],
];
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Administração - Empreende Comunidade</title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= esc(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body style="background:#f5f7f5">
<div class="adm">
  <nav class="adm-menu" aria-label="Menu administrativo">
    <span class="marca text-white h5 mb-0"><i class="bi bi-flower1"></i> Administração</span>
    <ul class="nav flex-md-column">
      <?php foreach ($itens as $chave => [$arquivo, $icone, $texto]): ?>
        <li class="nav-item"><a class="nav-link<?= $pagina === $chave ? ' active' : '' ?>" href="<?= esc(url('admin/' . $arquivo)) ?>"><i class="bi bi-<?= $icone ?>"></i> <?= $texto ?></a></li>
      <?php endforeach; ?>
    </ul>
    <div class="mt-md-auto">
      <a class="nav-link" href="<?= esc(url('index.php')) ?>"><i class="bi bi-box-arrow-up-right"></i> Ver o site</a>
      <form method="post" action="<?= esc(url('admin/logout.php')) ?>"><?= csrf_field() ?><button class="btn btn-link nav-link w-100 text-start"><i class="bi bi-box-arrow-left"></i> Sair</button></form>
    </div>
  </nav>
  <main class="adm-main" id="conteudo">
  <?= mostrar_flash() ?>
