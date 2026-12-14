<?php
/**
 * Cria (ou redefine a senha de) um usuário admin.
 * Uso (terminal/SSH/codespace):  php tools/criar-admin.php "Nome" email@exemplo.com
 * A senha é pedida no terminal, nunca por argumento nem fica no código.
 * Na HostGator sem SSH: crie o admin pelo phpMyAdmin inserindo o hash gerado
 * por password_hash() — ou rode este script uma vez e apague o arquivo depois.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Somente via terminal.');
}
require __DIR__ . '/../app/bootstrap.php';

$nome = $argv[1] ?? null;
$email = isset($argv[2]) ? mb_strtolower(trim($argv[2])) : null;
if (!$nome || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Uso: php tools/criar-admin.php \"Seu Nome\" seu@email.com\n");
    exit(1);
}
fwrite(STDOUT, 'Senha do admin (mín. 10 caracteres): ');
$senha = trim((string) fgets(STDIN));
if (strlen($senha) < 10) {
    fwrite(STDERR, "Senha muito curta.\n");
    exit(1);
}
$hash = password_hash($senha, PASSWORD_DEFAULT);
if (db_one('SELECT id FROM admins WHERE email = ?', [$email])) {
    db_exec('UPDATE admins SET nome = ?, senha_hash = ? WHERE email = ?', [$nome, $hash, $email]);
    echo "Senha do admin $email atualizada.\n";
} else {
    db_exec('INSERT INTO admins (nome, email, senha_hash) VALUES (?, ?, ?)', [$nome, $email, $hash]);
    echo "Admin $email criado. Acesse /admin/login.php\n";
}
