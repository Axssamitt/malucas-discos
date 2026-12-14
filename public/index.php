<?php
require __DIR__ . '/../app/bootstrap.php';

$generos = db_all('SELECT id, nome, slug FROM generos WHERE ativo = 1 ORDER BY ordem, nome');
$destaques = db_all(
    "SELECT p.id, p.slug, p.titulo, p.artista, p.ano, p.condicao, p.preco, p.preco_promocional, p.estoque,
            (SELECT arquivo FROM produto_imagens WHERE produto_id = p.id ORDER BY ordem, id LIMIT 1) AS imagem
       FROM produtos p WHERE p.ativo = 1 AND p.destaque = 1
      ORDER BY p.criado_em DESC LIMIT 8"
);
if (!$destaques) {
    $destaques = db_all(
        "SELECT p.id, p.slug, p.titulo, p.artista, p.ano, p.condicao, p.preco, p.preco_promocional, p.estoque,
                (SELECT arquivo FROM produto_imagens WHERE produto_id = p.id ORDER BY ordem, id LIMIT 1) AS imagem
           FROM produtos p WHERE p.ativo = 1 ORDER BY p.criado_em DESC LIMIT 8"
    );
}

$tituloPagina = 'Discos de vinil';
require __DIR__ . '/../app/views/header.php';
?>
<section class="hero">
  <h1>MALUCAS <span>DISCOS</span></h1>
  <p>Os discos mais malucos do Brasil! 🇧🇷</p>
  <a class="btn" href="/catalogo.php">VER CATÁLOGO</a>
</section>

<h2>Explore por gênero</h2>
<div class="generos">
  <?php foreach ($generos as $g): ?>
    <a class="genero" href="/catalogo.php?genero=<?= e($g['slug']) ?>">
      <span class="emoji"><?= GENERO_EMOJI[$g['nome']] ?? '💿' ?></span><?= e($g['nome']) ?>
    </a>
  <?php endforeach; ?>
</div>

<h2>Destaques</h2>
<?php if ($destaques): ?>
  <div class="grid">
    <?php foreach ($destaques as $p) { require __DIR__ . '/../app/views/product-card.php'; } ?>
  </div>
<?php else: ?>
  <div class="vazio"><p><strong>Nenhum disco ainda</strong></p><p>Os discos estão chegando! Volte em breve.</p></div>
<?php endif; ?>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
