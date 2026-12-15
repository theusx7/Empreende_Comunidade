<?php
$pagina = 'sobre';
$titulo = 'Sobre o projeto - Empreende Comunidade';
require __DIR__ . '/includes/header.php';

$etapas = [
    ['Cadastro', 'Você cria sua conta no site com e-mail e senha.'],
    ['Negócio', 'Na sua área, você preenche os dados, a foto e o contato do negócio.'],
    ['Aprovação', 'A equipe confere o cadastro e libera para publicar.'],
    ['Vitrine', 'Seu negócio passa a aparecer para toda a comunidade.'],
];
?>
<section class="hero"><div class="container"><h1>Sobre o projeto</h1>
  <p class="lead mb-0">O Empreende Comunidade é um projeto de extensão que aproxima a Unilins, a comunidade e os pequenos empreendedores.</p></div></section>

<section class="secao"><div class="container"><div class="row g-5">
  <div class="col-lg-6">
    <h2>Por que o projeto existe</h2>
    <p>Muita gente sabe cozinhar, costurar, fazer artesanato ou prestar algum serviço, mas tem dificuldade para precificar, conseguir clientes, divulgar e organizar o dinheiro.</p>
    <p>A Unilins tem conhecimento que ajuda com esses problemas. O projeto leva esse conhecimento para perto de quem precisa e também aprende com a realidade da comunidade.</p>
  </div>
  <div class="col-lg-6">
    <h2>Objetivos</h2>
    <ul>
      <li>Ajudar as pessoas a transformar habilidades e ideias em uma renda mais organizada.</li>
      <li>Oferecer orientação, mentoria e capacitação sobre o dia a dia de quem empreende.</li>
      <li>Dar visibilidade para os pequenos negócios na vitrine de empreendedores.</li>
      <li>Acompanhar o impacto das ações com dados reais.</li>
    </ul>
  </div>
</div></div></section>

<section class="secao secao-clara"><div class="container">
  <h2>Como você participa</h2>
  <div class="row g-4 mt-1">
    <?php foreach ($etapas as $i => [$titulo_etapa, $descricao]): ?>
      <div class="col-sm-6 col-lg-3"><div class="cartao"><div class="passo"><?= $i + 1 ?></div><h3 class="h5"><?= esc($titulo_etapa) ?></h3><p class="mb-0"><?= esc($descricao) ?></p></div></div>
    <?php endforeach; ?>
  </div>
</div></section>

<section class="secao"><div class="container"><div class="row g-4">
  <div class="col-md-6"><div class="vazio"><h3 class="h5">Empreende Comunidade</h3>Bruno, Leonardo, Matheus Gonçalves, Matheus Lima</div></div>
  <div class="col-md-6"><div class="vazio"><h3 class="h5">Parceiros</h3>Os parceiros vão aparecer aqui depois de confirmados.</div></div>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
