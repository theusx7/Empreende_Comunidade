<?php
require_once __DIR__ . '/../config/config.php';
exigir_admin();

$pdo = conectar();
$erro = '';
$situacoes = ['ativo' => 'Ativo', 'concluido' => 'Concluído', 'desligado' => 'Desligado'];
$edit = null;

if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM participantes WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
    $edit = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);

    if (($_POST['acao'] ?? '') === 'excluir') {
        $stmt = $pdo->prepare('DELETE FROM participantes WHERE id = ?');
        $stmt->execute([$id]);
        definir_flash('Participante excluído.');
    } else {
        $dados = [
            'nome' => trim($_POST['nome'] ?? ''),
            'telefone' => preg_replace('/\D/', '', $_POST['telefone'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'bairro' => trim($_POST['bairro'] ?? ''),
            'situacao' => $_POST['situacao'] ?? 'ativo',
        ];

        $emailInvalido = $dados['email'] !== '' && !filter_var($dados['email'], FILTER_VALIDATE_EMAIL);

        if ($dados['nome'] === '' || !isset($situacoes[$dados['situacao']]) || $emailInvalido) {
            $erro = 'Informe o nome e, se preencher o e-mail, use um e-mail válido.';
            $edit = $dados + ['id' => $id];
        } elseif ($id) {
            $stmt = $pdo->prepare('UPDATE participantes SET nome = :nome, telefone = :telefone, email = :email, bairro = :bairro, situacao = :situacao WHERE id = :id');
            $stmt->execute($dados + ['id' => $id]);
            definir_flash('Participante atualizado.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO participantes (nome, telefone, email, bairro, situacao) VALUES (:nome, :telefone, :email, :bairro, :situacao)');
            $stmt->execute($dados);
            definir_flash('Participante cadastrado.');
        }
    }

    if (!$erro) {
        header('Location: ' . url('admin/participantes.php'));
        exit;
    }
}

$q = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare('SELECT * FROM participantes WHERE nome LIKE ? ORDER BY nome');
$stmt->execute(['%' . addcslashes($q, '%_\\') . '%']);
$lista = $stmt->fetchAll();

$pagina = 'participantes';
require __DIR__ . '/../includes/admin_header.php';
?>
<h1 class="h3 mb-3">Participantes</h1>
<?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= esc($erro) ?></div><?php endif; ?>
<form method="post" class="cartao mb-4">
  <h2 class="h5"><?= !empty($edit['id']) ? 'Editar participante' : 'Cadastrar participante' ?></h2>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
  <div class="row g-2">
    <div class="col-md-4">
      <label class="form-label" for="nome">Nome</label>
      <input class="form-control" id="nome" name="nome" value="<?= esc($edit['nome'] ?? '') ?>" required>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="telefone">Telefone</label>
      <input class="form-control" id="telefone" name="telefone" value="<?= esc($edit['telefone'] ?? '') ?>">
    </div>
    <div class="col-md-5">
      <label class="form-label" for="email">E-mail</label>
      <input class="form-control" type="email" id="email" name="email" value="<?= esc($edit['email'] ?? '') ?>">
    </div>
    <div class="col-md-5">
      <label class="form-label" for="bairro">Bairro</label>
      <input class="form-control" id="bairro" name="bairro" value="<?= esc($edit['bairro'] ?? '') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label" for="situacao">Situação</label>
      <select class="form-select" id="situacao" name="situacao">
        <?php foreach ($situacoes as $valor => $texto): ?>
          <option value="<?= $valor ?>" <?= ($edit['situacao'] ?? 'ativo') === $valor ? 'selected' : '' ?>><?= $texto ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex align-items-end gap-2">
      <button class="btn btn-primary">Salvar participante</button>
      <?php if ($edit): ?><a class="btn btn-outline-secondary" href="participantes.php">Cancelar</a><?php endif; ?>
    </div>
  </div>
</form>
<form class="mb-3" method="get"><div class="input-group"><input class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Buscar por nome" aria-label="Buscar por nome"><button class="btn btn-primary">Buscar</button></div></form>
<div class="cartao">
<?php if ($lista): ?>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Nome</th><th>Contato</th><th>Bairro</th><th>Situação</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($lista as $p): ?>
        <tr>
          <td><strong><?= esc($p['nome']) ?></strong></td>
          <td class="small"><?= esc($p['email']) ?><br><?= esc($p['telefone']) ?></td>
          <td><?= esc($p['bairro']) ?></td>
          <td><?= esc($situacoes[$p['situacao']]) ?></td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="?editar=<?= (int) $p['id'] ?>">Editar</a>
            <form method="post" class="d-inline" onsubmit="return confirm('Excluir este participante?')">
              <?= csrf_field() ?>
              <input type="hidden" name="acao" value="excluir">
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">Excluir</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
<?php else: ?>
  <div class="vazio">Nenhum participante ainda. Cadastre alguém acima ou espere novos cadastros pelo site.</div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
