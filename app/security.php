<?php
declare(strict_types=1);

/** Sessão segura, CSRF e rate-limit simples baseado em arquivo (HostGator-friendly). */

function md_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('malucas_sessao');
    session_start();
}

function csrf_token(): string
{
    md_session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

function csrf_check(): void
{
    md_session_start();
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(419);
        exit('Sessão expirada. Volte e tente novamente.');
    }
}

/**
 * Rate limit por IP+chave em arquivo temporário. Fail-open: se não der para
 * gravar, não bloqueia ninguém (só não limita) — mesma lição do juliospizzahouse.
 * Retorna true se a ação é permitida.
 */
function rate_limit(string $key, int $max, int $windowSeconds): bool
{
    $dir = sys_get_temp_dir() . '/malucas_rate_limit';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        $dir = __DIR__ . '/.rate_limit';
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            return true; // fail-open
        }
    }
    if (!is_writable($dir)) {
        return true;
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
    $file = $dir . '/' . hash('sha256', $key . '|' . $ip) . '.json';
    $now = time();
    $hits = [];
    if (is_readable($file)) {
        $hits = json_decode((string) file_get_contents($file), true) ?: [];
    }
    $hits = array_values(array_filter($hits, fn ($t) => is_int($t) && $t > $now - $windowSeconds));
    if (count($hits) >= $max) {
        return false;
    }
    $hits[] = $now;
    @file_put_contents($file, json_encode($hits), LOCK_EX);
    return true;
}

function md_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self'; form-action 'self' https://www.mercadopago.com.br https://www.mercadopago.com; base-uri 'self'");
}
