<?php
require_once __DIR__ . '/config/config.php';
exigir_participante();

$pdo = conectar();
$participante = buscar_participante();
$partId = (int) $participante['id'];
$erro = '';
$edit = null;

if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM negocios WHERE id = ? AND participante_id = ?');
    $stmt->execute([(int) $_GET['editar'], $partId]);
    $edit = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acao = $_POST['acao'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    try {
        if ($acao === 'salvar') {
            $dados = [
                'nome' => trim($_POST['nome'] ?? ''),
                'categoria' => $_POST['categoria'] ?? '',
                'descricao_curta' => trim($_POST['descricao_curta'] ?? ''),
                'descricao' => trim($_POST['descricao'] ?? ''),
                'regiao' => trim($_POST['regiao'] ?? ''),
                'whatsapp' => preg_replace('/\D/', '', $_POST['whatsapp'] ?? ''),
                'whatsapp_autorizado' => isset($_POST['whatsapp_autorizado']) ? 1 : 0,
                'publicacao' => 'pendente',
            ];

            if ($dados['nome'] === '' || $dados['descricao_curta'] === '' || !in_array($dados['categoria'], CATEGORIAS, true)) {
                throw new RuntimeException('Preencha o nome do negócio, a categoria e a descrição curta.');
            }
            if ($dados['whatsapp_autorizado'] && strlen($dados['whatsapp']) < 10) {
                throw new RuntimeException('Informe o WhatsApp com DDD ou desmarque a autorização para divulgar.');
            }

            $novaImagem = salvar_imagem($_FILES['imagem'] ?? []);

            if ($id) {
                $stmt = $pdo->prepare('SELECT imagem FROM negocios WHERE id = ? AND participante_id = ?');
                $stmt->execute([$id, $partId]);
                $atual = $stmt->fetch();

                if (!$atual) {
                    throw new RuntimeException('Negócio não encontrado na sua conta.');
                }

                if ($novaImagem) {
                    apagar_imagem($atual['imagem']);
                    $dados['imagem'] = $novaImagem;
                }

                $set = [];
                foreach ($dados as $coluna => $valor) {
                    $set[] = "$coluna = :$coluna";
                }
                $dados['id'] = $id;
                $dados['participante_id'] = $partId;

                $stmt = $pdo->prepare('UPDATE negocios SET ' . implode(', ', $set) . ' WHERE id = :id AND participante_id = :participante_id');
                $stmt->execute($dados);
                definir_flash('Negócio atualizado e enviado de novo para aprovação.');
            } else {
                $dados['imagem'] = $novaImagem;
                $dados['participante_id'] = $partId;

                $colunas = implode(', ', array_keys($dados));
                $marcadores = ':' . implode(', :', array_keys($dados));
                $stmt = $pdo->prepare("INSERT INTO negocios ($colunas) VALUES ($marcadores)");
                $stmt->execute($dados);
                definir_flash('Negócio cadastrado! Agora é só esperar a equipe aprovar para ele aparecer na vitrine.');
            }

            header('Location: ' . url('minha-area.php'));
            exit;
        } elseif ($acao === 'excluir') {
            $stmt = $pdo->prepare('SELECT imagem FROM negocios WHERE id = ? AND participante_id = ?');
            $stmt->execute([$id, $partId]);
            $negocio = $stmt->fetch();

            if ($negocio) {
                apagar_imagem($negocio['imagem']);
                $stmt = $pdo->prepare('DELETE FROM negocios WHERE id = ? AND participante_id = ?');
                $stmt->execute([$id, $partId]);
                definir_flash('Negócio excluído.');
            }

            header('Location: ' . url('minha-area.php'));
            exit;
        }
    } catch (RuntimeException $ex) {
        $erro = $ex->getMessage();
        $edit = $_POST + ['id' => $id];
    }
}

$stmt = $pdo->prepare('SELECT * FROM negocios WHERE participante_id = ? ORDER BY criado_em DESC');
$stmt->execute([$partId]);
$meus = $stmt->fetchAll();

$situacoes = [
    'pendente' => ['warning', 'Aguardando aprovação'],
    'aprovado' => ['success', 'Publicado na vitrine'],
    'oculto'   => ['secondary', 'Oculto pela administração'],
];

$pagina = 'minha-area';
$titulo = 'Minha área - Empreende Comunidade';
require __DIR__ . '/includes/header.php';
?>
<section class="secao"><div class="container">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h1 class="h2 text-success mb-1">Olá, <?= esc($_SESSION['usuario']['nome']) ?></h1>
      <p class="text-muted mb-0">Cadastre seu negócio abaixo. Quando a equipe aprovar, ele aparece na vitrine e na página inicial.</p>
    </div>
    <form method="post" action="<?= esc(url('sair.php')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-box-arrow-right"></i> Sair</button>
    </form>
  </div>

  <?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= esc($erro) ?></div><?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="cartao mb-4">
    <h2 class="h5 mb-3"><?= !empty($edit['id']) ? 'Editar meu negócio' : 'Cadastrar meu negócio' ?></h2>
    <?= csrf_field() ?>
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <div class="row g-3">
      <div class="col-md-5">
        <label class="form-label" for="nome">Nome do negócio</label>
        <input class="form-control" id="nome" name="nome" value="<?= esc($edit['nome'] ?? '') ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="categoria">Categoria</label>
        <select class="form-select" id="categoria" name="categoria" required>
          <option value="">Escolha</option>
          <?php foreach (CATEGORIAS as $c): ?>
            <option <?= ($edit['categoria'] ?? '') === $c ? 'selected' : '' ?>><?= esc($c) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="regiao">Região ou bairro atendido</label>
        <input class="form-control" id="regiao" name="regiao" value="<?= esc($edit['regiao'] ?? ($participante['bairro'] ?? '')) ?>">
      </div>
      <div class="col-12">
        <label class="form-label" for="descricao_curta">Resumo do que você oferece (aparece no card)</label>
        <input class="form-control" id="descricao_curta" name="descricao_curta" maxlength="255" value="<?= esc($edit['descricao_curta'] ?? '') ?>" required>
      </div>
      <div class="col-12">
        <label class="form-label" for="descricao">Descrição completa <span class="text-muted fw-normal">(opcional)</span></label>
        <textarea class="form-control" id="descricao" name="descricao" rows="3"><?= esc($edit['descricao'] ?? '') ?></textarea>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="imagem">Foto do negócio ou produto (JPG, PNG ou WebP, até 2 MB)</label>
        <input class="form-control" type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp">
      </div>
      <div class="col-md-6">
        <label class="form-label" for="whatsapp">WhatsApp para clientes <span class="text-muted fw-normal">(opcional)</span></label>
        <input class="form-control" id="whatsapp" name="whatsapp" value="<?= esc($edit['whatsapp'] ?? ($participante['telefone'] ?? '')) ?>" placeholder="(11) 99999-0000">
        <div class="form-check mt-2">
          <input class="form-check-input" type="checkbox" id="wa" name="whatsapp_autorizado" <?= !empty($edit['whatsapp_autorizado']) ? 'checked' : '' ?>>
          <label class="form-check-label small" for="wa">Autorizo mostrar esse WhatsApp na vitrine pública</label>
        </div>
      </div>
    </div>
    <div class="mt-3 d-flex flex-wrap gap-2">
      <button class="btn btn-laranja" type="submit"><?= !empty($edit['id']) ? 'Salvar e reenviar para aprovação' : 'Enviar negócio para aprovação' ?></button>
      <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= esc(url('minha-area.php')) ?>">Cancelar</a><?php endif; ?>
    </div>
  </form>

  <div class="cartao">
    <h2 class="h5 mb-3">Meus negócios cadastrados</h2>
    <?php if ($meus): ?>
      <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Negócio</th><th>Situação</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($meus as $n): ?>
            <?php [$cor, $texto] = $situacoes[$n['publicacao']]; ?>
            <tr>
              <td>
                <strong><?= esc($n['nome']) ?></strong><br>
                <small class="text-muted"><?= esc($n['categoria']) ?><?= $n['regiao'] ? ' - ' . esc($n['regiao']) : '' ?></small>
              </td>
              <td><span class="badge text-bg-<?= $cor ?>"><?= esc($texto) ?></span></td>
              <td class="text-end text-nowrap">
                <?php if ($n['publicacao'] === 'aprovado'): ?>
                  <a class="btn btn-sm btn-outline-success" href="<?= esc(url('vitrine.php?id=' . (int) $n['id'])) ?>">Ver na vitrine</a>
                <?php endif; ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= esc(url('minha-area.php?editar=' . (int) $n['id'])) ?>">Editar</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Excluir este negócio?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="acao" value="excluir">
                  <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Excluir</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php else: ?>
      <div class="vazio">Você ainda não cadastrou nenhum negócio. Preencha o formulário acima para enviar o primeiro!</div>
    <?php endif; ?>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
