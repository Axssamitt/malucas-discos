<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function brl(float|int|string $v): string
{
    return 'R$ ' . number_format((float) $v, 2, ',', '.');
}

function slugify(string $s): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
    $s = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $s) ?? '');
    return trim($s, '-') ?: 'item';
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $msg, string $type = 'ok'): void
{
    md_session_start();
    $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type];
}

function flash_html(): string
{
    md_session_start();
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $out .= '<div class="flash flash-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

function old(string $key, string $default = ''): string
{
    return e((string) ($_POST[$key] ?? $default));
}

/** URL pública de uma imagem de produto (uploads/) ou placeholder em CSS. */
function produto_img(array $produto): ?string
{
    $img = $produto['imagem'] ?? null;
    return $img ? '/uploads/' . basename((string) $img) : null;
}

function preco_final(array $p): float
{
    $promo = isset($p['preco_promocional']) && $p['preco_promocional'] !== null && (float) $p['preco_promocional'] > 0;
    return $promo ? (float) $p['preco_promocional'] : (float) $p['preco'];
}

const GENERO_EMOJI = [
    'Metal' => '🤘', 'Hard Rock' => '🎸', 'Progressivo' => '🌀', 'Punk' => '🧷',
    'Hard Core' => '💥', 'Country' => '🤠', 'Folk' => '🪕', 'Bluegrass' => '🎻',
    'MPB' => '🇧🇷', 'Rock Nacional' => '🎤', 'Rock Internacional' => '🌍', 'Blues' => '🎷',
    'Soul' => '🕺', 'Hip Hop' => '🎧', 'Rap Nacional' => '🔥', 'Ska' => '🏁',
    "Funk 70's" => '🪩', 'Alternativo' => '🦇', 'Grunge' => '🧥', 'Garage' => '🚗',
    'Surf Music' => '🏄', 'Pop Atual' => '✨', 'Lançamentos Selos Nacionais' => '💿',
];
