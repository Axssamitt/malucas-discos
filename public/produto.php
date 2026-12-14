<?php
require __DIR__ . '/../app/bootstrap.php';

$slug = (string) ($_GET['slug'] ?? '');
$p = db_one(
    'SELECT id, slug, titulo, artista, ano, selo, condicao, formato, descricao, tracklist,
            preco, preco_promocional, estoque
       FROM produtos WHERE slug = ? AND ativo = 1',
    [$slug]
);
if (!$p) {
    http_response_code(404);
    $tituloPagina = 'Disco não encontrado';
    require __DIR__ . '/../app/views/header.php';
    echo '<div class="vazio"><h1>Produto não encontrado</h1><p>Este disco não existe ou foi removido.</p>'
        . '<p><a class="btn" href="/catalogo.php">Voltar ao catálogo</a></p></div>';
    require __DIR__ . '/../app/views/footer.php';
    exit;
}

$imagens = db_all('SELECT arquivo FROM produto_imagens WHERE produto_id = ? ORDER BY ordem, id', [$p['id']]);
$generos = db_all(
    'SELECT g.nome, g.slug FROM produto_generos pg JOIN generos g ON g.id = pg.genero_id
      WHERE pg.produto_id = ? ORDER BY g.nome',
    [$p['id']]
);

$tituloPagina = $p['titulo'] . ' — ' . $p['artista'];
$descricaoPagina = mb_substr(trim($p['artista'] . ' — ' . $p['titulo'] . '. ' . ($p['descricao'] ?? '')), 0, 160);
$ogImagem = $imagens ? (md_config()['app_url'] . '/uploads/' . basename($imagens[0]['arquivo'])) : null;
require __DIR__ . '/../app/views/header.php';
?>
<p><a href="/catalogo.php">← Catálogo</a></p>
<div class="produto">
  <div class="galeria">
    <?php if ($imagens): ?>
      <img id="fotoPrincipal" src="/uploads/<?= e(basename($imagens[0]['arquivo'])) ?>"
           alt="<?= e($p['titulo'] . ' — ' . $p['artista']) ?>">
      <?php if (count($imagens) > 1): ?>
        <div class="miniaturas">
          <?php foreach ($imagens as $img): ?>
            <img src="/uploads/<?= e(basename($img['arquivo'])) ?>" alt="" loading="lazy">
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <div class="vinil-grande"><span class="vinil" aria-hidden="true"></span></div>
    <?php endif; ?>
  </div>

  <div>
    <p class="card-artista"><?= e($p['artista']) ?></p>
    <h1><?= e($p['titulo']) ?></h1>
    <p class="preco">
      <?php if (!empty($p['preco_promocional']) && (float) $p['preco_promocional'] > 0): ?>
        <s><?= brl((float) $p['preco']) ?></s>
      <?php endif; ?>
      <strong><?= brl(preco_final($p)) ?></strong>
    </p>
    <p class="detalhes">
      <?php if ($p['ano']): ?><strong>Ano:</strong> <?= (int) $p['ano'] ?><br><?php endif; ?>
      <?php if ($p['selo']): ?><strong>Selo:</strong> <?= e($p['selo']) ?><br><?php endif; ?>
      <?php if ($p['formato']): ?><strong>Formato:</strong> <?= e($p['formato']) ?><br><?php endif; ?>
      <?php if ($p['condicao']): ?><strong>Condição:</strong> <?= e($p['condicao']) ?><br><?php endif; ?>
      <strong>Estoque:</strong> <?= (int) $p['estoque'] > 0 ? (int) $p['estoque'] . ' un.' : 'esgotado' ?>
    </p>
    <?php if ($generos): ?>
      <div class="chips">
        <?php foreach ($generos as $g): ?>
          <a class="chip" href="/catalogo.php?genero=<?= e($g['slug']) ?>"><?= e($g['nome']) ?></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ((int) $p['estoque'] > 0): ?>
      <form method="post" action="/carrinho.php" style="display:flex;gap:10px;align-items:end">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="adicionar">
        <input type="hidden" name="produto_id" value="<?= (int) $p['id'] ?>">
        <span class="campo" style="margin:0"><label for="qtd">Qtd.</label>
          <input id="qtd" type="number" name="quantidade" value="1" min="1" max="<?= (int) $p['estoque'] ?>" style="width:90px">
        </span>
        <button class="btn" type="submit">Adicionar ao carrinho</button>
      </form>
    <?php else: ?>
      <button class="btn" disabled>Esgotado</button>
    <?php endif; ?>

    <?php if (!empty($p['descricao'])): ?>
      <h2>Sobre o disco</h2>
      <p><?= nl2br(e($p['descricao'])) ?></p>
    <?php endif; ?>
    <?php if (!empty($p['tracklist'])): ?>
      <h2>Faixas</h2>
      <div class="tracklist"><?= e($p['tracklist']) ?></div>
    <?php endif; ?>
    <p class="detalhes">Pagamento via Pix, cartão ou boleto. Envio pelos Correios (PAC/SEDEX) com código de rastreio.</p>
  </div>
</div>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
