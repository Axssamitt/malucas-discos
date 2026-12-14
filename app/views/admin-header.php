<?php /** Cabeçalho do admin. Espera $tituloPagina e $admin. */ ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($tituloPagina ?? 'Admin') ?> | Malucas Discos Admin</title>
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/css/style.css">
<style>
.admin-nav{display:flex;gap:16px;flex-wrap:wrap;margin:14px 0 22px}
.admin-nav a{border:1px solid var(--borda);border-radius:999px;padding:6px 16px}
.admin-nav a:hover{border-color:var(--vermelho)}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin:18px 0}
.stat{background:var(--painel);border:1px solid var(--borda);border-radius:14px;padding:18px}
.stat strong{font-size:1.8rem;display:block;color:var(--vermelho2)}
</style>
</head>
<body>
<header class="topo">
  <a class="logo" href="/admin/">MALUCAS<span>DISCOS</span></a>
  <span style="color:var(--muted)">admin</span>
  <nav class="menu">
    <a href="/" target="_blank" rel="noopener">Ver loja</a>
    <a href="/admin/logout.php">Sair (<?= e($admin['nome'] ?? '') ?>)</a>
  </nav>
</header>
<main class="container">
<nav class="admin-nav">
  <a href="/admin/">Painel</a>
  <a href="/admin/produtos.php">Produtos</a>
  <a href="/admin/produto-editar.php">+ Novo disco</a>
  <a href="/admin/generos.php">Gêneros</a>
  <a href="/admin/pedidos.php">Pedidos</a>
  <a href="/admin/configuracoes.php">Configurações</a>
</nav>
<?= flash_html() ?>
