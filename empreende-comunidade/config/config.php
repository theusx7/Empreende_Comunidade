<?php

const DB_HOST = 'localhost';
const DB_NAME = 'empreende_comunidade';
const DB_USER = 'root';
const DB_PASS = '';

const BASE_URL = '/empreende-comunidade';
const UPLOAD_DIR = __DIR__ . '/../uploads/';

const CONTATO_EMAIL = '';
const CONTATO_INSTAGRAM = '';

const CATEGORIAS = ['Alimentação', 'Artesanato', 'Beleza e estética', 'Vestuário', 'Serviços', 'Tecnologia', 'Outros'];

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS'])
    ]);
    session_start();
}

function conectar(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    return $pdo;
}

function contar_registros(string $sql, array $params = []): int
{
    $stmt = conectar()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function esc($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function url(string $caminho = ''): string
{
    return BASE_URL . '/' . ltrim($caminho, '/');
}

function csrf_field(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . esc($_SESSION['csrf']) . '">';
}

function csrf_check(): void
{
    $token_sessao = $_SESSION['csrf'] ?? '';
    $token_form = $_POST['csrf'] ?? '';

    if (!hash_equals($token_sessao, $token_form)) {
        http_response_code(419);
        exit('Sua sessão expirou. Volte para a página anterior, atualize e tente de novo.');
    }
}

function definir_flash(string $mensagem, string $tipo = 'success'): void
{
    $_SESSION['flash'] = [$mensagem, $tipo];
}

function mostrar_flash(): string
{
    if (!isset($_SESSION['flash'])) {
        return '';
    }

    [$mensagem, $tipo] = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return '<div class="alert alert-' . esc($tipo) . '" role="alert">' . esc($mensagem) . '</div>';
}

function senha_confere(string $senha, string $armazenada): bool
{
    if (password_get_info($armazenada)['algo'] === null) {
        return hash_equals($armazenada, $senha);
    }

    return password_verify($senha, $armazenada);
}

function exigir_admin(): void
{
    $perfil = $_SESSION['usuario']['perfil'] ?? '';
    if ($perfil !== 'admin') {
        header('Location: ' . url('admin/login.php'));
        exit;
    }
}

function exigir_participante(): void
{
    $perfil = $_SESSION['usuario']['perfil'] ?? '';
    if ($perfil !== 'participante') {
        header('Location: ' . url('entrar.php'));
        exit;
    }
}

function buscar_participante(): array
{
    $pdo = conectar();
    $usuario_id = (int) ($_SESSION['usuario']['id'] ?? 0);

    $stmt = $pdo->prepare('SELECT * FROM participantes WHERE usuario_id = ? LIMIT 1');
    $stmt->execute([$usuario_id]);
    $participante = $stmt->fetch();

    if ($participante) {
        return $participante;
    }

    $stmt = $pdo->prepare('SELECT nome, email FROM usuarios WHERE id = ?');
    $stmt->execute([$usuario_id]);
    $usuario = $stmt->fetch();

    $stmt = $pdo->prepare('INSERT INTO participantes (usuario_id, nome, email) VALUES (?, ?, ?)');
    $stmt->execute([$usuario_id, $usuario['nome'] ?? 'Participante', $usuario['email'] ?? null]);

    $stmt = $pdo->prepare('SELECT * FROM participantes WHERE usuario_id = ? LIMIT 1');
    $stmt->execute([$usuario_id]);
    return $stmt->fetch();
}

function salvar_imagem(array $arquivo): ?string
{
    if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $limite = 2 * 1024 * 1024;
    if ($arquivo['error'] !== UPLOAD_ERR_OK || $arquivo['size'] > $limite) {
        throw new RuntimeException('A imagem não pôde ser enviada ou passa de 2 MB.');
    }

    $extensoes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($arquivo['tmp_name']);

    if (!isset($extensoes[$mime])) {
        throw new RuntimeException('Envie a imagem em JPG, PNG ou WebP.');
    }

    $nome = bin2hex(random_bytes(12)) . '.' . $extensoes[$mime];

    if (!move_uploaded_file($arquivo['tmp_name'], UPLOAD_DIR . $nome)) {
        throw new RuntimeException('Não foi possível salvar a imagem. Veja a permissão da pasta uploads.');
    }

    return $nome;
}

function apagar_imagem($nome): void
{
    if (!$nome) {
        return;
    }

    $caminho = UPLOAD_DIR . basename($nome);
    if (is_file($caminho)) {
        unlink($caminho);
    }
}
