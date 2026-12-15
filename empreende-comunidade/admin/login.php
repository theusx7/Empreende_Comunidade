<?php
require_once __DIR__ . '/../config/config.php';

if (($_SESSION['usuario']['perfil'] ?? '') === 'admin') {
    header('Location: ' . url('admin/index.php'));
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $stmt = conectar()->prepare("SELECT * FROM usuarios WHERE email = ? AND ativo = 1 AND perfil = 'admin'");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario && senha_confere($senha, $usuario['senha_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id' => $usuario['id'],
            'nome' => $usuario['nome'],
            'perfil' => $usuario['perfil'],
        ];
        header('Location: ' . url('admin/index.php'));
        exit;
    }

    usleep(400000);
    $erro = 'E-mail ou senha incorretos. Confira e tente de novo.';
}
?><!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entrar - Administração</title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@800&family=Public+Sans:wght@400;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= esc(url('assets/css/style.css')) ?>" rel="stylesheet"></head>
<body class="d-flex align-items-center" style="min-height:100vh;background:var(--claro)">
<main class="container" style="max-width:420px">
  <p class="text-center"><a class="marca h4" href="<?= esc(url('index.php')) ?>"><i class="bi bi-flower1"></i> Empreende Comunidade</a></p>
  <form method="post" class="cartao">
    <h1 class="h4 mb-3">Entrar na administração</h1>
    <?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= esc($erro) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="email">E-mail</label><input class="form-control" type="email" id="email" name="email" required autofocus></div>
    <div class="mb-4"><label class="form-label" for="senha">Senha</label>
      <div class="input-group"><input class="form-control" type="password" id="senha" name="senha" required>
      <button class="btn btn-outline-secondary" type="button" id="ver" aria-label="Mostrar ou ocultar a senha"><i class="bi bi-eye"></i></button></div></div>
    <button class="btn btn-primary w-100" type="submit">Entrar</button>
  </form>
</main>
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
</body></html>
