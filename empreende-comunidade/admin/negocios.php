<?php
require_once __DIR__ . '/../config/config.php';
exigir_admin();

$pdo = conectar();
$erro = '';
$edit = null;

if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM negocios WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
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
                'participante_id' => (int) ($_POST['participante_id'] ?? 0) ?: null,
            ];

            if ($dados['nome'] === '' || $dados['descricao_curta'] === '' || !in_array($dados['categoria'], CATEGORIAS, true)) {
                throw new RuntimeException('Preencha o nome, a categoria e a descrição curta.');
            }
            if ($dados['whatsapp_autorizado'] && strlen($dados['whatsapp']) < 10) {
                throw new RuntimeException('Informe o WhatsApp com DDD ou desmarque a autorização.');
            }

            $novaImagem = salvar_imagem($_FILES['imagem'] ?? []);

            if ($id) {
                if ($novaImagem) {
                    $stmt = $pdo->prepare('SELECT imagem FROM negocios WHERE id = ?');
                    $stmt->execute([$id]);
                    apagar_imagem($stmt->fetchColumn());
                    $dados['imagem'] = $novaImagem;
                }

                $set = [];
                foreach ($dados as $coluna => $valor) {
                    $set[] = "$coluna = :$coluna";
                }
                $dados['id'] = $id;

                $stmt = $pdo->prepare('UPDATE negocios SET ' . implode(', ', $set) . ' WHERE id = :id');
                $stmt->execute($dados);
            } else {
                $dados['imagem'] = $novaImagem;

                $colunas = implode(', ', array_keys($dados));
                $marcadores = ':' . implode(', :', array_keys($dados));
                $stmt = $pdo->prepare("INSERT INTO negocios ($colunas) VALUES ($marcadores)");
                $stmt->execute($dados);
            }
            definir_flash('Negócio salvo.');
        } elseif ($acao === 'publicacao' && in_array($_POST['valor'] ?? '', ['aprovado', 'oculto', 'pendente'], true)) {
            $stmt = $pdo->prepare('UPDATE negocios SET publicacao = ? WHERE id = ?');
            $stmt->execute([$_POST['valor'], $id]);
            definir_flash('Publicação atualizada.');
        } elseif ($acao === 'excluir') {
            $stmt = $pdo->prepare('SELECT imagem FROM negocios WHERE id = ?');
            $stmt->execute([$id]);
            apagar_imagem($stmt->fetchColumn());

            $stmt = $pdo->prepare('DELETE FROM negocios WHERE id = ?');
            $stmt->execute([$id]);
            definir_flash('Negócio excluído.');
        }

        header('Location: ' . url('admin/negocios.php'));
        exit;
    } catch (RuntimeException $ex) {
        $erro = $ex->getMessage();
        $edit = $_POST + ['id' => $id];
    }
}

$lista = $pdo->query("SELECT n.*, p.nome AS participante
    FROM negocios n
    LEFT JOIN participantes p ON p.id = n.participante_id
    ORDER BY FIELD(n.publicacao, 'pendente', 'aprovado', 'oculto'), n.criado_em DESC")->fetchAll();
$participantes = $pdo->query('SELECT id, nome FROM participantes ORDER BY nome')->fetchAll();

$situacoes = [
    'pendente' => ['warning', 'Aguardando aprovação'],
    'aprovado' => ['success', 'Publicado'],
    'oculto'   => ['secondary', 'Oculto'],
];

function botao_publicacao(int $id, string $valor, string $texto, string $cor): string
{
    return '<form method="post" class="d-inline">' . csrf_field()
        . '<input type="hidden" name="acao" value="publicacao">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="valor" value="' . $valor . '">'
        . '<button class="btn btn-sm btn-' . $cor . '">' . $texto . '</button></form> ';
}

$pagina = 'negocios';
require __DIR__ . '/../includes/admin_header.php';
?>
<h1 class="h3 mb-3">Negócios</h1>
<?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= esc($erro) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="cartao mb-4">
  <h2 class="h5"><?= !empty($edit['id']) ? 'Editar negócio' : 'Cadastrar negócio' ?></h2>
  <?= csrf_field() ?>
  <input type="hidden" name="acao" value="salvar">
  <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
  <div class="row g-2">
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
      <label class="form-label" for="regiao">Região atendida</label>
      <input class="form-control" id="regiao" name="regiao" value="<?= esc($edit['regiao'] ?? '') ?>">
    </div>
    <div class="col-12">
      <label class="form-label" for="descricao_curta">Descrição curta</label>
      <input class="form-control" id="descricao_curta" name="descricao_curta" maxlength="255" value="<?= esc($edit['descricao_curta'] ?? '') ?>" required>
    </div>
    <div class="col-12">
      <label class="form-label" for="descricao">Descrição completa</label>
      <textarea class="form-control" id="descricao" name="descricao" rows="3"><?= esc($edit['descricao'] ?? '') ?></textarea>
    </div>
    <div class="col-md-4">
      <label class="form-label" for="participante_id">Participante responsável</label>
      <select class="form-select" id="participante_id" name="participante_id">
        <option value="">Nenhum</option>
        <?php foreach ($participantes as $p): ?>
          <option value="<?= (int) $p['id'] ?>" <?= (int) ($edit['participante_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['nome']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label" for="imagem">Foto principal (JPG, PNG ou WebP, até 2 MB)</label>
      <input class="form-control" type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="col-md-4">
      <label class="form-label" for="whatsapp">WhatsApp do negócio</label>
      <input class="form-control" id="whatsapp" name="whatsapp" value="<?= esc($edit['whatsapp'] ?? '') ?>">
      <div class="form-check mt-1">
        <input class="form-check-input" type="checkbox" id="wa" name="whatsapp_autorizado" <?= !empty($edit['whatsapp_autorizado']) ? 'checked' : '' ?>>
        <label class="form-check-label small" for="wa">O empreendedor autorizou divulgar este número</label>
      </div>
    </div>
  </div>
  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary">Salvar negócio</button>
    <?php if ($edit): ?><a class="btn btn-outline-secondary" href="negocios.php">Cancelar</a><?php endif; ?>
  </div>
</form>
<div class="cartao">
<?php if ($lista): ?>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Negócio</th><th>Situação</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($lista as $n): ?>
        <?php [$cor, $texto] = $situacoes[$n['publicacao']]; ?>
        <tr>
          <td><strong><?= esc($n['nome']) ?></strong><br><small class="text-muted"><?= esc($n['categoria']) ?><?= $n['participante'] ? ' - ' . esc($n['participante']) : '' ?></small></td>
          <td><span class="badge text-bg-<?= $cor ?>"><?= $texto ?></span></td>
          <td class="text-end text-nowrap">
            <?php if ($n['publicacao'] !== 'aprovado'): ?>
              <?= botao_publicacao((int) $n['id'], 'aprovado', 'Aprovar', 'success') ?>
            <?php else: ?>
              <?= botao_publicacao((int) $n['id'], 'oculto', 'Ocultar', 'secondary') ?>
            <?php endif; ?>
            <a class="btn btn-sm btn-outline-primary" href="?editar=<?= (int) $n['id'] ?>">Editar</a>
            <form method="post" class="d-inline" onsubmit="return confirm('Excluir este negócio?')">
              <?= csrf_field() ?>
              <input type="hidden" name="acao" value="excluir">
              <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">Excluir</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
<?php else: ?>
  <div class="vazio">Nenhum negócio cadastrado. Use o formulário acima.</div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
