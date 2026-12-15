<?php
$pagina = 'painel';
require __DIR__ . '/../includes/admin_header.php';
$pdo = conectar();

$cards = [
    ['Participantes', 'people', contar_registros("SELECT COUNT(*) FROM participantes")],
    ['Negócios para aprovar', 'hourglass-split', contar_registros("SELECT COUNT(*) FROM negocios WHERE publicacao = 'pendente'")],
    ['Negócios publicados', 'check-circle', contar_registros("SELECT COUNT(*) FROM negocios WHERE publicacao = 'aprovado'")],
    ['Total de negócios', 'shop', contar_registros("SELECT COUNT(*) FROM negocios")],
];
$pendentes = $cards[1][2];

$sqlParticipantes = "SELECT DATE_FORMAT(criado_em, '%Y-%m') AS mes, COUNT(*) AS total
    FROM participantes
    WHERE criado_em >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
    GROUP BY mes";
$sqlNegocios = "SELECT DATE_FORMAT(criado_em, '%Y-%m') AS mes, COUNT(*) AS total
    FROM negocios
    WHERE criado_em >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
    GROUP BY mes";
$partPorMes = $pdo->query($sqlParticipantes)->fetchAll(PDO::FETCH_KEY_PAIR);
$negPorMes = $pdo->query($sqlNegocios)->fetchAll(PDO::FETCH_KEY_PAIR);

$mesesGrafico = [];
$serieParticipantes = [];
$serieNegocios = [];
for ($i = 5; $i >= 0; $i--) {
    $data = strtotime(date('Y-m-01') . " -$i months");
    $chave = date('Y-m', $data);

    $mesesGrafico[] = date('m/Y', $data);
    $serieParticipantes[] = (int) ($partPorMes[$chave] ?? 0);
    $serieNegocios[] = (int) ($negPorMes[$chave] ?? 0);
}

$nomesSituacao = ['ativo' => 'Ativo', 'concluido' => 'Concluído', 'desligado' => 'Desligado'];
$contagemSituacao = $pdo->query("SELECT situacao, COUNT(*) FROM participantes GROUP BY situacao")->fetchAll(PDO::FETCH_KEY_PAIR);
$dadosSituacao = [];
foreach ($nomesSituacao as $chave => $nome) {
    $dadosSituacao[] = (int) ($contagemSituacao[$chave] ?? 0);
}

$nomesPublicacao = ['aprovado' => 'Publicado', 'pendente' => 'Aguardando aprovação', 'oculto' => 'Oculto'];
$contagemPublicacao = $pdo->query("SELECT publicacao, COUNT(*) FROM negocios GROUP BY publicacao")->fetchAll(PDO::FETCH_KEY_PAIR);
$dadosPublicacao = [];
foreach ($nomesPublicacao as $chave => $nome) {
    $dadosPublicacao[] = (int) ($contagemPublicacao[$chave] ?? 0);
}

$recentes = $pdo->query("SELECT nome, categoria, publicacao, criado_em FROM negocios ORDER BY criado_em DESC LIMIT 5")->fetchAll();
$situacoes = [
    'pendente' => ['warning', 'Aguardando aprovação'],
    'aprovado' => ['success', 'Publicado'],
    'oculto'   => ['secondary', 'Oculto'],
];
?>
<h1 class="h3 mb-4">Olá, <?= esc($_SESSION['usuario']['nome']) ?></h1>
<?php if ($pendentes > 0): ?>
<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4" role="alert">
  <span><strong><?= (int) $pendentes ?> negócio(s)</strong> esperando aprovação para aparecer na vitrine.</span>
  <a class="btn btn-sm btn-warning" href="<?= esc(url('admin/negocios.php')) ?>">Revisar e aprovar</a>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <?php foreach ($cards as [$texto, $icone, $quantidade]): ?>
    <div class="col-6 col-xl"><div class="cartao indicador"><div class="icone mb-0"><i class="bi bi-<?= $icone ?>"></i></div><div><div class="valor"><?= (int) $quantidade ?></div><div class="small text-muted"><?= esc($texto) ?></div></div></div></div>
  <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-7"><div class="cartao"><h2 class="h5">Participantes e negócios por mês</h2><canvas id="gMes" height="130"></canvas></div></div>
  <div class="col-lg-5"><div class="cartao"><h2 class="h5">Situação dos negócios</h2><canvas id="gNeg" height="200"></canvas></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-5"><div class="cartao"><h2 class="h5">Situação dos participantes</h2><canvas id="gPart" height="200"></canvas></div></div>
  <div class="col-lg-7"><div class="cartao"><div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Negócios recentes</h2><a href="<?= esc(url('admin/negocios.php')) ?>">Ver todos</a></div>
    <?php if ($recentes): ?>
      <div class="table-responsive"><table class="table align-middle mb-0"><tbody>
        <?php foreach ($recentes as $r): ?>
          <?php [$cor, $texto] = $situacoes[$r['publicacao']]; ?>
          <tr>
            <td><strong><?= esc($r['nome']) ?></strong><br><small class="text-muted"><?= esc($r['categoria']) ?></small></td>
            <td><span class="badge text-bg-<?= $cor ?>"><?= esc($texto) ?></span></td>
            <td class="text-end text-muted"><?= esc(date('d/m/Y', strtotime($r['criado_em']))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody></table></div>
    <?php else: ?>
      <div class="vazio">Nenhum negócio cadastrado ainda.</div>
    <?php endif; ?>
  </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(gMes, {
  type: 'bar',
  data: {
    labels: <?= json_encode($mesesGrafico, JSON_HEX_TAG) ?>,
    datasets: [
      { label: 'Participantes', data: <?= json_encode($serieParticipantes) ?>, backgroundColor: '#176B4D', borderRadius: 8 },
      { label: 'Negócios', data: <?= json_encode($serieNegocios) ?>, backgroundColor: '#F39A38', borderRadius: 8 }
    ]
  },
  options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});

new Chart(gNeg, {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_values($nomesPublicacao), JSON_HEX_TAG) ?>,
    datasets: [{ data: <?= json_encode($dadosPublicacao) ?>, backgroundColor: ['#176B4D', '#F39A38', '#adb5bd'] }]
  }
});

new Chart(gPart, {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_values($nomesSituacao), JSON_HEX_TAG) ?>,
    datasets: [{ data: <?= json_encode($dadosSituacao) ?>, backgroundColor: ['#25845F', '#176B4D', '#adb5bd'] }]
  }
});
</script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
