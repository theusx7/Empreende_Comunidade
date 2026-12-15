<?php
$pagina = 'inicio';
require __DIR__ . '/includes/header.php';

$pdo = conectar();

$negocios = $pdo->query("SELECT * FROM negocios WHERE publicacao = 'aprovado' ORDER BY criado_em DESC LIMIT 3")->fetchAll();

$impacto = [
    'Participantes atendidos' => contar_registros("SELECT COUNT(*) FROM participantes WHERE situacao IN ('ativo', 'concluido')"),
    'Negócios apoiados'       => contar_registros("SELECT COUNT(*) FROM negocios WHERE publicacao = 'aprovado'"),
];

$passos = [
    ['Crie sua conta', 'Cadastre seu e-mail e uma senha na área do empreendedor.'],
    ['Cadastre seu negócio', 'Preencha o nome, a categoria, a descrição, a foto e o WhatsApp.'],
    ['Aprovação da equipe', 'A equipe confere as informações e libera a divulgação.'],
    ['Ganhe visibilidade', 'Seu negócio aparece na vitrine de empreendedores.'],
];

if (($_SESSION['usuario']['perfil'] ?? '') === 'participante') {
    $urlCadastro = url('minha-area.php');
} else {
    $urlCadastro = url('cadastro.php');
}

$temas = [
    ['lightbulb', 'Empreendedorismo', 'Como começar um pequeno negócio e enxergar oportunidades.'],
    ['tag', 'Precificação', 'Como calcular os custos e chegar num preço justo para você e para o cliente.'],
    ['piggy-bank', 'Organização financeira', 'Controlar o que entra e o que sai e separar o dinheiro pessoal do negócio.'],
    ['megaphone', 'Marketing digital', 'Divulgar no Instagram e vender pelo WhatsApp.'],
    ['chat-heart', 'Atendimento ao cliente', 'Atender bem e conversar melhor para o cliente voltar a comprar.'],
    ['patch-check', 'Formalização e MEI', 'Entender como virar MEI e quais são as obrigações básicas.'],
];
?>
<section class="hero">
  <div class="container"><div class="row align-items-center g-5">
    <div class="col-lg-7">
      <h1>Sua habilidade pode virar uma oportunidade.</h1>
      <p class="lead">Ajudamos pequenos empreendedores a tirar as ideias do papel e a transformar o que sabem fazer em renda.</p>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-laranja btn-lg" href="<?= esc($urlCadastro) ?>">Cadastrar meu negócio</a>
        <a class="btn btn-outline-primary btn-lg" href="<?= esc(url('sobre.php')) ?>">Conhecer o projeto</a>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="etiquetas" aria-hidden="true">
        <div class="etiqueta"><i class="bi bi-cake2"></i> Bolos e doces</div>
        <div class="etiqueta"><i class="bi bi-scissors"></i> Costura e ajustes</div>
        <div class="etiqueta"><i class="bi bi-brush"></i> Artesanato</div>
        <div class="etiqueta"><i class="bi bi-wrench-adjustable"></i> Serviços</div>
        <div class="renda">= renda</div>
      </div>
    </div>
  </div></div>
</section>

<section class="secao"><div class="container">
  <h2>Como funciona?</h2>
  <div class="row g-4 mt-1">
    <?php foreach ($passos as $i => [$titulo_passo, $descricao]): ?>
      <div class="col-sm-6 col-lg-3"><div class="cartao"><div class="passo"><?= $i + 1 ?></div><h3 class="h5"><?= esc($titulo_passo) ?></h3><p class="mb-0"><?= esc($descricao) ?></p></div></div>
    <?php endforeach; ?>
  </div>
</div></section>

<section class="secao secao-clara" id="empreendedores"><div class="container">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <h2 class="mb-0">Conheça nossos empreendedores</h2>
    <div class="d-flex align-items-center gap-3">
      <a class="btn btn-sm btn-outline-primary" href="<?= esc($urlCadastro) ?>">Cadastrar meu negócio</a>
      <a href="<?= esc(url('vitrine.php')) ?>">Ver todos</a>
    </div>
  </div>
  <?php if ($negocios): ?>
    <div class="row g-4">
      <?php foreach ($negocios as $negocio): ?>
        <?= card_negocio($negocio) ?>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="vazio">Os primeiros negócios vão aparecer aqui quando forem aprovados.</div>
  <?php endif; ?>
</div></section>

<section class="secao" id="aprender"><div class="container">
  <h2>O que você pode aprender?</h2>
  <div class="row g-4 mt-1">
    <?php foreach ($temas as [$icone, $titulo_tema, $descricao]): ?>
      <div class="col-md-6 col-lg-4"><div class="cartao"><div class="icone"><i class="bi bi-<?= esc($icone) ?>"></i></div><h3 class="h5"><?= esc($titulo_tema) ?></h3><p class="mb-0"><?= esc($descricao) ?></p></div></div>
    <?php endforeach; ?>
  </div>
</div></section>

<section class="impacto" id="impacto"><div class="container">
  <h2 class="text-white mb-4">Nosso impacto</h2>
  <div class="row g-4">
    <?php foreach ($impacto as $rotulo => $numero): ?>
      <div class="col-6 col-md-4"><div class="num"><?= (int) $numero ?></div><div><?= esc($rotulo) ?></div></div>
    <?php endforeach; ?>
  </div>
  <p class="small mt-4 mb-0 opacity-75">Os números vêm dos cadastros feitos aqui no site.</p>
</div></section>

<section class="chamada"><div class="container">
  <h2>Você tem uma habilidade. A gente ajuda a transformar em oportunidade.</h2>
  <a class="btn btn-laranja btn-lg" href="<?= esc($urlCadastro) ?>">Cadastrar meu negócio</a>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
