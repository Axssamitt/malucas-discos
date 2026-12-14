<?php /** Card de produto. Espera $p (linha de produtos com imagem). */ ?>
<article class="card">
  <a class="card-img" href="/produto.php?slug=<?= e($p['slug']) ?>">
    <?php if ($img = produto_img($p)): ?>
      <img src="<?= e($img) ?>" alt="<?= e($p['titulo'] . ' — ' . $p['artista']) ?>" loading="lazy">
    <?php else: ?>
      <span class="vinil" aria-hidden="true"></span>
    <?php endif; ?>
    <?php if ((int) $p['estoque'] <= 0): ?><span class="tag-esgotado">Esgotado</span><?php endif; ?>
  </a>
  <div class="card-corpo">
    <p class="card-artista"><?= e($p['artista']) ?></p>
    <h3><a href="/produto.php?slug=<?= e($p['slug']) ?>"><?= e($p['titulo']) ?></a></h3>
    <p class="card-meta"><?= e(trim(($p['ano'] ?: '') . ' ' . ($p['condicao'] ?: ''))) ?></p>
    <p class="preco">
      <?php if (!empty($p['preco_promocional']) && (float) $p['preco_promocional'] > 0): ?>
        <s><?= brl((float) $p['preco']) ?></s>
      <?php endif; ?>
      <strong><?= brl(preco_final($p)) ?></strong>
    </p>
    <?php if ((int) $p['estoque'] > 0): ?>
      <form method="post" action="/carrinho.php">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="adicionar">
        <input type="hidden" name="produto_id" value="<?= (int) $p['id'] ?>">
        <button class="btn" type="submit">Adicionar ao carrinho</button>
      </form>
    <?php else: ?>
      <button class="btn" disabled>Esgotado</button>
    <?php endif; ?>
  </div>
</article>
