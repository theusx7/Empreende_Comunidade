<?php

if (PHP_SAPI !== 'cli') {
    exit('Execute apenas pelo terminal.');
}

require __DIR__ . '/../config/config.php';

$nome = $argv[1] ?? '';
$email = $argv[2] ?? '';
$senha = $argv[3] ?? '';

if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 8) {
    exit("Uso: php database/criar_admin.php \"Nome\" email senha (mínimo 8 caracteres)\n");
}

$sql = "INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?, ?, ?, 'admin')";
$stmt = conectar()->prepare($sql);
$stmt->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);

echo "Administrador criado.\n";
