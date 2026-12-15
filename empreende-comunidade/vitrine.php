<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/components.php';
$pagina = 'vitrine';
$pdo = conectar();

if (($_SESSION['usuario']['perfil'] ?? '') === 'participante') {
    $urlCadastro = url('minha-area.php');
} else {
    $urlCadastro = url('cadastro.php');
}

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM negocios WHERE id = ? AND publicacao = 'aprovado'");
    $stmt->execute([(int) $_GET['id']]);
    $n = $stmt->fetch();

    if (!$n) {
        http_response_code(404);
        $titulo = 'Negócio não encontrado';
        require __DIR__ . '/includes/header.php';
        echo '<div class="container secao"><div class="vazio">Este negócio não está disponível. <a href="' . esc(url('vitrine.php')) . '">Voltar à vitrine</a></div></div>';
        require __DIR__ . '/includes/footer.php';
        exit;
    }

    $titulo = $n['nome'] . ' - Empreende Comunidade';
    require __DIR__ . '/includes/header.php';

    $zap = preg_replace('/\D/', '', (string) $n['whatsapp']);
    if (strlen($zap) <= 11) {
        $zap = '55' . $zap;
    }
    ?>
    <section class="secao"><div class="container" style="max-width:860px">
      <a href="<?= esc(url('vitrine.php')) ?>" class="d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Voltar à vitrine</a>
      <?php if ($n['imagem']): ?>
        <img class="img-card mb-4" style="aspect-ratio:21/9" src="<?= esc(url('uploads/' . $n['imagem'])) ?>" alt="Foto de <?= esc($n['nome']) ?>">
      <?php else: ?>
        <div class="img-card img-ph mb-4" style="aspect-ratio:21/9" aria-hidden="true"><i class="bi bi-shop"></i></div>
      <?php endif; ?>
      <span class="selo"><?= esc($n['categoria']) ?></span>
      <h1 class="h2 mt-2"><?= esc($n['nome']) ?></h1>
      <?php if ($n['regiao']): ?><p><i class="bi bi-geo-alt"></i> Atende: <?= esc($n['regiao']) ?></p><?php endif; ?>
      <p class="lead"><?= esc($n['descricao_curta']) ?></p>
      <?php if ($n['descricao']): ?><p><?= nl2br(esc($n['descricao'])) ?></p><?php endif; ?>
      <?php if ($n['whatsapp_autorizado'] && $n['whatsapp']): ?>
        <a class="btn btn-laranja btn-lg mt-2" href="https://wa.me/<?= esc($zap) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Chamar no WhatsApp</a>
      <?php endif; ?>
    </div></section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$cat = $_GET['cat'] ?? '';
$q = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM negocios WHERE publicacao = 'aprovado'";
$params = [];

if (in_array($cat, CATEGORIAS, true)) {
    $sql .= ' AND categoria = ?';
    $params[] = $cat;
}

if ($q !== '') {
    $sql .= ' AND (nome LIKE ? OR descricao_curta LIKE ? OR descricao LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$stmt = $pdo->prepare($sql . ' ORDER BY nome');
$stmt->execute($params);
$lista = $stmt->fetchAll();

$titulo = 'Empreendedores - Empreende Comunidade';
require __DIR__ . '/includes/header.php';
?>
<section class="hero"><div class="container">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <h1 class="mb-0">Empreendedores da comunidade</h1>
    <a class="btn btn-laranja" href="<?= esc($urlCadastro) ?>"><i class="bi bi-plus-circle"></i> Cadastrar meu negócio</a>
  </div>
  <form class="row g-2 mt-3" method="get" role="search">
    <div class="col-md-8"><label class="visually-hidden" for="q">Buscar</label><input class="form-control" id="q" name="q" value="<?= esc($q) ?>" placeholder="Busque pelo nome do negócio, produto ou serviço"></div>
    <?php if ($cat): ?><input type="hidden" name="cat" value="<?= esc($cat) ?>"><?php endif; ?>
    <div class="col-md-4"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-search"></i> Buscar</button></div>
  </form>
  <div class="d-flex flex-wrap gap-2 mt-3">
    <a class="btn btn-sm <?= $cat === '' ? 'btn-primary' : 'btn-outline-primary' ?>" href="?q=<?= urlencode($q) ?>">Todas</a>
    <?php foreach (CATEGORIAS as $c): ?>
      <a class="btn btn-sm <?= $cat === $c ? 'btn-primary' : 'btn-outline-primary' ?>" href="?cat=<?= urlencode($c) ?>&q=<?= urlencode($q) ?>"><?= esc($c) ?></a>
    <?php endforeach; ?>
  </div>
</div></section>
<section class="secao"><div class="container">
  <?php if ($lista): ?>
    <div class="row g-4">
      <?php foreach ($lista as $negocio): ?>
        <?= card_negocio($negocio, 'Ver detalhes') ?>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="vazio">Nenhum negócio encontrado. Tente buscar outra coisa ou escolher outra categoria.</div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
