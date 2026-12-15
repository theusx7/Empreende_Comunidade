<?php
require_once __DIR__ . '/config/config.php';

if (($_SESSION['usuario']['perfil'] ?? '') === 'participante') {
    header('Location: ' . url('minha-area.php'));
    exit;
}

$erros = [];
$valores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    foreach (['nome', 'telefone', 'email', 'bairro'] as $campo) {
        $valores[$campo] = trim($_POST[$campo] ?? '');
    }
    $valores['email'] = mb_strtolower($valores['email']);

    $telefone = preg_replace('/\D/', '', $valores['telefone']);
    $senha = $_POST['senha'] ?? '';
    $confirmar = $_POST['confirmar_senha'] ?? '';

    if (mb_strlen($valores['nome']) < 3) {
        $erros['nome'] = 'Informe seu nome completo.';
    }
    if (strlen($telefone) < 10 || strlen($telefone) > 13) {
        $erros['telefone'] = 'Informe o telefone com DDD, por exemplo (11) 99999-0000.';
    }
    if (!filter_var($valores['email'], FILTER_VALIDATE_EMAIL)) {
        $erros['email'] = 'Informe um e-mail válido.';
    }
    if ($valores['bairro'] === '') {
        $erros['bairro'] = 'Informe seu bairro ou região.';
    }
    if (strlen($senha) < 8) {
        $erros['senha'] = 'A senha precisa ter pelo menos 8 caracteres.';
    }
    if ($senha !== $confirmar) {
        $erros['confirmar_senha'] = 'As senhas não são iguais.';
    }
    if (empty($_POST['consentimento'])) {
        $erros['consentimento'] = 'Para criar a conta você precisa autorizar o uso dos dados.';
    }

    $pdo = conectar();

    if (!isset($erros['email'])) {
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->execute([$valores['email']]);
        if ($stmt->fetch()) {
            $erros['email'] = 'Já existe uma conta com esse e-mail. Use a página de login.';
        }
    }

    if (!$erros) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?, ?, ?, 'participante')");
            $stmt->execute([$valores['nome'], $valores['email'], password_hash($senha, PASSWORD_DEFAULT)]);
            $usuarioId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare('SELECT id FROM participantes WHERE email = ? AND usuario_id IS NULL ORDER BY id DESC LIMIT 1');
            $stmt->execute([$valores['email']]);
            $participanteId = $stmt->fetchColumn();

            if ($participanteId) {
                $stmt = $pdo->prepare("UPDATE participantes SET usuario_id = ?, telefone = COALESCE(NULLIF(telefone, ''), ?), bairro = COALESCE(NULLIF(bairro, ''), ?) WHERE id = ?");
                $stmt->execute([$usuarioId, $telefone, $valores['bairro'], $participanteId]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO participantes (usuario_id, nome, telefone, email, bairro, situacao) VALUES (?, ?, ?, ?, ?, 'ativo')");
                $stmt->execute([$usuarioId, $valores['nome'], $telefone, $valores['email'], $valores['bairro']]);
            }

            $pdo->commit();

            session_regenerate_id(true);
            $_SESSION['usuario'] = [
                'id' => $usuarioId,
                'nome' => $valores['nome'],
                'perfil' => 'participante',
            ];
            definir_flash('Conta criada! Agora cadastre seu negócio abaixo para enviar para aprovação.');
            header('Location: ' . url('minha-area.php'));
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erros['geral'] = 'Não foi possível concluir o cadastro. Tente de novo.';
        }
    }
}

$pagina = 'cadastro';
$titulo = 'Criar conta - Empreende Comunidade';
require __DIR__ . '/includes/header.php';
?>
<section class="secao"><div class="container" style="max-width:620px">
  <h1 class="h2 text-success">Criar conta de empreendedor</h1>
  <p>Cadastre seu e-mail e uma senha para entrar na sua área, cadastrar seu negócio e acompanhar a aprovação para aparecer na vitrine.</p>
  <?php if (!empty($erros['geral'])): ?><div class="alert alert-danger" role="alert"><?= esc($erros['geral']) ?></div><?php endif; ?>
  <?php if ($erros && empty($erros['geral'])): ?><div class="alert alert-danger" role="alert">Tem campos com erro. Confira e tente de novo.</div><?php endif; ?>
  <form method="post" novalidate class="cartao">
    <?= csrf_field() ?>
    <?= campo('nome', 'Nome completo', $valores, $erros) ?>
    <div class="row">
      <div class="col-md-6"><?= campo('telefone', 'Telefone ou WhatsApp', $valores, $erros, 'tel') ?></div>
      <div class="col-md-6"><?= campo('email', 'E-mail', $valores, $erros, 'email') ?></div>
    </div>
    <?= campo('bairro', 'Bairro ou região', $valores, $erros) ?>
    <div class="row">
      <div class="col-md-6">
        <div class="mb-3">
          <label class="form-label" for="senha">Senha (mínimo 8 caracteres)</label>
          <input class="form-control<?= isset($erros['senha']) ? ' is-invalid' : '' ?>" type="password" id="senha" name="senha" minlength="8" required>
          <?php if (isset($erros['senha'])): ?><div class="invalid-feedback"><?= esc($erros['senha']) ?></div><?php endif; ?>
        </div>
      </div>
      <div class="col-md-6">
        <div class="mb-3">
          <label class="form-label" for="confirmar_senha">Confirmar senha</label>
          <input class="form-control<?= isset($erros['confirmar_senha']) ? ' is-invalid' : '' ?>" type="password" id="confirmar_senha" name="confirmar_senha" minlength="8" required>
          <?php if (isset($erros['confirmar_senha'])): ?><div class="invalid-feedback"><?= esc($erros['confirmar_senha']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="form-check mb-4">
      <input class="form-check-input<?= isset($erros['consentimento']) ? ' is-invalid' : '' ?>" type="checkbox" name="consentimento" id="consentimento" value="1" required>
      <label class="form-check-label" for="consentimento">Autorizo o uso dos meus dados para gerenciar minha conta e publicar meu negócio depois que a equipe aprovar (LGPD).</label>
      <?php if (isset($erros['consentimento'])): ?><div class="invalid-feedback"><?= esc($erros['consentimento']) ?></div><?php endif; ?>
    </div>
    <button class="btn btn-laranja btn-lg w-100" type="submit">Criar minha conta</button>
    <p class="text-center mt-3 mb-0 small">Já tem conta? <a href="<?= esc(url('entrar.php')) ?>">Entrar aqui</a></p>
  </form>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
