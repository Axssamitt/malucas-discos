<?php
/** Cabeçalho público. Espera: $tituloPagina, $descricaoPagina (opcional), $ogImagem (opcional). */
$c = md_config();
$titulo = ($tituloPagina ?? 'Malucas Discos') . ' | Malucas Discos';
$descricao = $descricaoPagina ?? 'Discos de vinil novos e usados: rock, metal, MPB, blues e raridades. Os discos mais malucos do Brasil! Enviamos para todo o Brasil pelos Correios.';
$cliente = cliente_atual();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?></title>
<meta name="description" content="<?= e($descricao) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta property="og:site_name" content="Malucas Discos">
<meta property="og:title" content="<?= e($titulo) ?>">
<meta property="og:description" content="<?= e($descricao) ?>">
<?php if (!empty($ogImagem)): ?><meta property="og:image" content="<?= e($ogImagem) ?>"><?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="topo">
  <a class="logo" href="/">MALUCAS<span>DISCOS</span></a>
  <button class="menu-btn" id="menuBtn" aria-label="Abrir menu" aria-expanded="false">☰</button>
  <nav class="menu" id="menu">
    <a href="/">Início</a>
    <a href="/catalogo.php">Catálogo</a>
    <a href="/contato.php">Contato</a>
    <a href="/conta.php"><?= $cliente ? 'Olá, ' . e(explode(' ', $cliente['nome'])[0]) : 'Entrar' ?></a>
    <a class="carrinho-link" href="/carrinho.php">🛒 Carrinho<?php if (cart_count()): ?> <span class="badge"><?= cart_count() ?></span><?php endif; ?></a>
  </nav>
</header>
<main class="container">
<?= flash_html() ?>
