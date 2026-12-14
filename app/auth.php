<?php
declare(strict_types=1);

/** Autenticação de cliente e de admin (password_hash + sessão httpOnly). */

function cliente_atual(): ?array
{
    md_session_start();
    if (empty($_SESSION['cliente_id'])) {
        return null;
    }
    return db_one(
        'SELECT id, nome, email, telefone, cpf, cep, endereco, numero, complemento, bairro, cidade, uf
           FROM clientes WHERE id = ?',
        [(int) $_SESSION['cliente_id']]
    );
}

function cliente_login(string $email, string $senha): bool
{
    $c = db_one('SELECT id, senha_hash FROM clientes WHERE email = ?', [mb_strtolower(trim($email))]);
    if (!$c || !password_verify($senha, (string) $c['senha_hash'])) {
        return false;
    }
    md_session_start();
    session_regenerate_id(true);
    $_SESSION['cliente_id'] = (int) $c['id'];
    return true;
}

function cliente_logout(): void
{
    md_session_start();
    unset($_SESSION['cliente_id']);
}

function admin_atual(): ?array
{
    md_session_start();
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    return db_one('SELECT id, nome, email FROM admins WHERE id = ?', [(int) $_SESSION['admin_id']]);
}

function admin_login(string $email, string $senha): bool
{
    $a = db_one('SELECT id, senha_hash FROM admins WHERE email = ?', [mb_strtolower(trim($email))]);
    if (!$a || !password_verify($senha, (string) $a['senha_hash'])) {
        return false;
    }
    md_session_start();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $a['id'];
    db_exec('UPDATE admins SET ultimo_login = CURRENT_TIMESTAMP WHERE id = ?', [(int) $a['id']]);
    return true;
}

function admin_logout(): void
{
    md_session_start();
    unset($_SESSION['admin_id']);
}

/** Protege páginas do admin. */
function admin_require(): array
{
    $a = admin_atual();
    if (!$a) {
        redirect('/admin/login.php');
    }
    return $a;
}
