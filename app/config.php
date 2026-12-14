<?php
declare(strict_types=1);

/**
 * Configuração central. Lê variáveis de ambiente reais (painel HostGator)
 * com fallback para um arquivo .env FORA do public_html.
 * Nenhum segredo fica no código.
 */

function md_env(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    if ($v !== false && $v !== '') {
        return $v;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string) $_ENV[$key];
    }
    static $fileEnv = null;
    if ($fileEnv === null) {
        $fileEnv = [];
        // Procura o .env: caminho explícito, acima do public_html, ou na raiz do projeto (dev).
        $candidates = array_filter([
            getenv('MALUCAS_ENV_FILE') ?: null,
            dirname(__DIR__, 2) . '/.env',          // home do usuário HostGator (acima de public_html)
            dirname(__DIR__) . '/.env',             // raiz do repo (codespace/dev)
            __DIR__ . '/.env',                      // junto do app/ (protegido, último recurso)
        ]);
        foreach ($candidates as $path) {
            if (is_readable($path)) {
                foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                        continue;
                    }
                    [$k, $val] = explode('=', $line, 2);
                    $fileEnv[trim($k)] = trim($val, " \t\"'");
                }
                break;
            }
        }
    }
    return $fileEnv[$key] ?? $default;
}

function md_config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }
    $cfg = [
        'app_name'    => md_env('APP_NAME', 'Malucas Discos'),
        'app_url'     => rtrim((string) md_env('APP_URL', ''), '/'),
        'app_env'     => md_env('APP_ENV', 'production'),
        'timezone'    => md_env('APP_TIMEZONE', 'America/Sao_Paulo'),

        // Banco (MySQL na HostGator; sqlite só para teste local)
        'db_driver'   => md_env('DB_DRIVER', 'mysql'),
        'db_host'     => md_env('DB_HOST', 'localhost'),
        'db_name'     => md_env('DB_NAME', ''),
        'db_user'     => md_env('DB_USER', ''),
        'db_pass'     => md_env('DB_PASS', ''),
        'db_path'     => md_env('DB_PATH', ''), // sqlite (dev)

        // Mercado Pago Checkout Pro (Pix, cartão, boleto — sem mensalidade)
        'mp_access_token'   => md_env('MP_ACCESS_TOKEN', ''),
        'mp_public_key'     => md_env('MP_PUBLIC_KEY', ''),
        'mp_webhook_secret' => md_env('MP_WEBHOOK_SECRET', ''),

        // Melhor Envio (cotação Correios PAC/SEDEX etc. — conta gratuita)
        'me_token'      => md_env('MELHOR_ENVIO_TOKEN', ''),
        'me_sandbox'    => md_env('MELHOR_ENVIO_SANDBOX', '0') === '1',
        'cep_origem'    => preg_replace('/\D/', '', (string) md_env('CEP_ORIGEM', '')),
        'frete_fixo'    => (float) md_env('FRETE_FIXO', '0'), // fallback se Melhor Envio indisponível

        // Resend (e-mail transacional, plano gratuito)
        'resend_key'    => md_env('RESEND_API_KEY', ''),
        'mail_from'     => md_env('MAIL_FROM', 'Malucas Discos <onboarding@resend.dev>'),
        'mail_loja'     => md_env('MAIL_LOJA', ''),

        'whatsapp'      => preg_replace('/\D/', '', (string) md_env('WHATSAPP_LOJA', '')),
        'instagram'     => md_env('INSTAGRAM_URL', ''),
    ];
    return $cfg;
}
