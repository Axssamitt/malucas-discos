<?php
require __DIR__ . '/../app/bootstrap.php';

$busca   = trim((string) ($_GET['q'] ?? ''));
$genero  = trim((string) ($_GET['genero'] ?? ''));
$ordem   = (string) ($_GET['ordem'] ?? 'recentes');
$pagina  = max(1, (int) ($_GET['pagina'] ?? 1));
$porPagina = 24;

$ordenacoes = [
    'recentes'    => 'p.criado_em DESC',
    'menor-preco' => 'COALESCE(NULLIF(p.preco_promocional,0), p.preco) ASC',
    'maior-preco' => 'COALESCE(NULLIF(p.preco_promocional,0), p.preco) DESC',
    'titulo'      => 'p.artista ASC, p.titulo ASC',
];
$orderBy = $ordenacoes[$ordem] ?? $ordenacoes['recentes'];

$where = ['p.ativo = 1'];
$params = [];
if ($busca !== '') {
    $where[] = '(p.titulo LIKE ? OR p.artista LIKE ? OR p.descricao LIKE ?)';
    $like = '%' . $busca . '%';
    array_push($params, $like, $like, $like);
}
if ($genero !== '') {
    $where[] = 'EXISTS (SELECT 1 FROM produto_generos pg JOIN generos g ON g.id = pg.genero_id
                         WHERE pg.produto_id = p.id AND g.slug = ?)';
    $params[] = $genero;
}
$whereSql = implode(' AND ', $where);

$total = (int) (db_one("SELECT COUNT(*) AS n FROM produtos p WHERE $whereSql", $params)['n'] ?? 0);
$paginas = max(1, (int) ceil($total / $porPagina));
$pagina = min($pagina, $paginas);
$offset = ($pagina - 1) * $porPagina;

$produtos = db_all(
    "SELECT p.id, p.slug, p.titulo, p.artista, p.ano, p.condicao, p.preco, p.preco_promocional, p.estoque,
            (SELECT arquivo FROM produto_imagens WHERE produto_id = p.id ORDER BY ordem, id LIMIT 1) AS imagem
       FROM produtos p WHERE $whereSql ORDER BY $orderBy LIMIT $porPagina OFFSET $offset",
    $params
);
$generos = db_all('SELECT nome, slug FROM generos WHERE ativo = 1 ORDER BY ordem, nome');

$tituloPagina = 'Catálogo de discos';
require __DIR__ . '/../app/views/header.php';
?>
<h1>Catálogo</h1>

<form class="filtros" method="get" action="/catalogo.php">
  <input type="search" name="q" value="<?= e($busca) ?>" placeholder="Buscar artista, disco…" aria-label="Buscar">
  <?php if ($genero !== ''): ?><input type="hidden" name="genero" value="<?= e($genero) ?>"><?php endif; ?>
  <select name="ordem" aria-label="Ordenar">
    <option value="recentes" <?= $ordem === 'recentes' ? 'selected' : '' ?>>Mais recentes</option>
    <option value="menor-preco" <?= $ordem === 'menor-preco' ? 'selected' : '' ?>>Menor preço</option>
    <option value="maior-preco" <?= $ordem === 'maior-preco' ? 'selected' : '' ?>>Maior preço</option>
    <option value="titulo" <?= $ordem === 'titulo' ? 'selected' : '' ?>>Artista A–Z</option>
  </select>
  <button class="btn" type="submit">Buscar</button>
</form>

<div class="chips">
  <a class="chip <?= $genero === '' ? 'ativo' : '' ?>" href="/catalogo.php<?= $busca !== '' ? '?q=' . urlencode($busca) : '' ?>">Todos</a>
  <?php foreach ($generos as $g): ?>
    <a class="chip <?= $genero === $g['slug'] ? 'ativo' : '' ?>"
       href="/catalogo.php?genero=<?= e($g['slug']) ?><?= $busca !== '' ? '&q=' . urlencode($busca) : '' ?>"><?= e($g['nome']) ?></a>
  <?php endforeach; ?>
</div>

<p><?= $total ?> disco<?= $total === 1 ? '' : 's' ?> encontrado<?= $total === 1 ? '' : 's' ?>.</p>

<?php if ($produtos): ?>
  <div class="grid">
    <?php foreach ($produtos as $p) { require __DIR__ . '/../app/views/product-card.php'; } ?>
  </div>
<?php else: ?>
  <div class="vazio"><p><strong>Nenhum disco encontrado</strong></p><p>Tente outra busca ou gênero.</p></div>
<?php endif; ?>

<?php if ($paginas > 1): ?>
  <nav class="paginacao" aria-label="Páginas">
    <?php for ($i = 1; $i <= $paginas; $i++): ?>
      <?php $qs = http_build_query(array_filter(['q' => $busca, 'genero' => $genero, 'ordem' => $ordem, 'pagina' => $i])); ?>
      <?php if ($i === $pagina): ?><span class="atual"><?= $i ?></span>
      <?php else: ?><a href="/catalogo.php?<?= e($qs) ?>"><?= $i ?></a><?php endif; ?>
    <?php endfor; ?>
  </nav>
<?php endif; ?>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
