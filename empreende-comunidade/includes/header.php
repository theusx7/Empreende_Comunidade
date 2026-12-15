<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/components.php';

$pagina = $pagina ?? '';
$titulo = $titulo ?? 'Empreende Comunidade - Da habilidade à renda';

$menu = [
    'inicio'     => ['index.php', 'Início'],
    'sobre'      => ['sobre.php', 'Sobre o projeto'],
    'vitrine'    => ['vitrine.php', 'Empreendedores'],
    'aprender'   => ['index.php#aprender', 'Aprendizagem'],
    'resultados' => ['index.php#impacto', 'Resultados'],
];
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($titulo) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= esc(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<a class="visually-hidden-focusable" href="#conteudo">Ir para o conteúdo</a>
<nav class="navbar navbar-expand-lg sticky-top">
  <div class="container">
    <a class="navbar-brand marca" href="<?= esc(url('index.php')) ?>"><i class="bi bi-flower1"></i> Empreende Comunidade</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Abrir menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav mx-auto">
        <?php foreach ($menu as $chave => [$link, $texto]): ?>
          <li class="nav-item"><a class="nav-link<?= $pagina === $chave ? ' active' : '' ?>" href="<?= esc(url($link)) ?>"><?= esc($texto) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <?php if (($_SESSION['usuario']['perfil'] ?? '') === 'participante'): ?>
          <a class="btn btn-laranja" href="<?= esc(url('minha-area.php')) ?>">Minha área</a>
        <?php else: ?>
          <a class="btn btn-outline-primary" href="<?= esc(url('entrar.php')) ?>">Entrar</a>
          <a class="btn btn-laranja" href="<?= esc(url('cadastro.php')) ?>">Cadastrar meu negócio</a>
        <?php endif; ?>
        <a class="btn btn-outline-secondary px-3" href="<?= esc(url('admin/login.php')) ?>" aria-label="Acesso administrativo" title="Acesso administrativo"><i class="bi bi-person-lock"></i></a>
      </div>
    </div>
  </div>
</nav>
<main id="conteudo">
<?php $mensagem = mostrar_flash(); ?>
<?php if ($mensagem): ?><div class="container mt-3"><?= $mensagem ?></div><?php endif; ?>
