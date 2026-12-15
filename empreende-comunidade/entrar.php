<?php
require_once __DIR__ . '/config/config.php';

if (($_SESSION['usuario']['perfil'] ?? '') === 'participante') {
    header('Location: ' . url('minha-area.php'));
    exit;
}

$erro = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = mb_strtolower(trim($_POST['email'] ?? ''));
    $senha = $_POST['senha'] ?? '';

    $stmt = conectar()->prepare("SELECT * FROM usuarios WHERE email = ? AND ativo = 1 AND perfil = 'participante'");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario && senha_confere($senha, $usuario['senha_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id' => $usuario['id'],
            'nome' => $usuario['nome'],
            'perfil' => $usuario['perfil'],
        ];
        header('Location: ' . url('minha-area.php'));
        exit;
    }

    usleep(400000);
    $erro = 'E-mail ou senha incorretos. Confira e tente de novo.';
}

$pagina = 'entrar';
$titulo = 'Entrar - Empreende Comunidade';
require __DIR__ . '/includes/header.php';
?>
<section class="secao"><div class="container" style="max-width:440px">
  <form method="post" class="cartao">
    <h1 class="h4 mb-2">Área do empreendedor</h1>
    <p class="text-muted small mb-3">Entre na sua conta para cadastrar seu negócio e ver se ele já foi aprovado.</p>
    <?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= esc($erro) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label" for="email">E-mail</label>
      <input class="form-control" type="email" id="email" name="email" value="<?= esc($email) ?>" required autofocus>
    </div>
    <div class="mb-4">
      <label class="form-label" for="senha">Senha</label>
      <div class="input-group">
        <input class="form-control" type="password" id="senha" name="senha" required>
        <button class="btn btn-outline-secondary" type="button" id="ver" aria-label="Mostrar ou ocultar a senha"><i class="bi bi-eye"></i></button>
      </div>
    </div>
    <button class="btn btn-primary w-100" type="submit">Entrar</button>
    <p class="text-center mt-3 mb-0 small">Ainda não tem conta? <a href="<?= esc(url('cadastro.php')) ?>">Criar conta</a></p>
  </form>
</div></section>
<script>
document.getElementById('ver').onclick = function () {
    var campo = document.getElementById('senha');
    if (campo.type === 'password') {
        campo.type = 'text';
        this.firstElementChild.className = 'bi bi-eye-slash';
    } else {
        campo.type = 'password';
        this.firstElementChild.className = 'bi bi-eye';
    }
};
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
