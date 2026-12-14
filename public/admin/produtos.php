<?php
require __DIR__ . '/../../app/bootstrap.php';
$admin = admin_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $acao = (string) ($_POST['acao'] ?? '');
    if ($id > 0 && $acao === 'alternar-ativo') {
        db_exec('UPDATE produtos SET ativo = 1 - ativo WHERE id = ?', [$id]);
    } elseif ($id > 0 && $acao === 'alternar-destaque') {
        db_exec('UPDATE produtos SET destaque = 1 - destaque WHERE id = ?', [$id]);
    } elseif ($id > 0 && $acao === 'excluir') {
        foreach (db_all('SELECT arquivo FROM produto_imagens WHERE produto_id = ?', [$id]) as $img) {
            @unlink(__DIR__ . '/../uploads/' . basename($img['arquivo']));
        }
        db_exec('DELETE FROM produtos WHERE id = ?', [$id]); // imagens/gêneros caem por CASCADE
        flash('Produto excluído.');
    }
    redirect('/admin/produtos.php');
}

$busca = trim((string) ($_GET['q'] ?? ''));
$where = '1=1';
$params = [];
if ($busca !== '') {
    $where = '(titulo LIKE ? OR artista LIKE ?)';
    $params = ['%' . $busca . '%', '%' . $busca . '%'];
}
$produtos = db_all(
    "SELECT id, slug, titulo, artista, preco, preco_promocional, estoque, destaque, ativo
       FROM produtos WHERE $where ORDER BY criado_em DESC LIMIT 200",
    $params
);

$tituloPagina = 'Produtos';
require __DIR__ . '/../../app/views/admin-header.php';
?>
<h1>Produtos</h1>
<p><a class="btn" href="/admin/produto-editar.php">+ Novo disco</a></p>
<form class="filtros" method="get">
  <input type="search" name="q" value="<?= e($busca) ?>" placeholder="Buscar artista/disco">
  <button class="btn btn-ghost" type="submit">Buscar</button>
</form>
<table>
  <thead><tr><th>Disco</th><th>Preço</th><th>Estoque</th><th>Destaque</th><th>Ativo</th><th>Ações</th></tr></thead>
  <tbody>
  <?php foreach ($produtos as $p): ?>
    <tr>
      <td><a href="/admin/produto-editar.php?id=<?= (int) $p['id'] ?>"><?= e($p['artista'] . ' — ' . $p['titulo']) ?></a></td>
      <td><?= brl(preco_final($p)) ?></td>
      <td><?= (int) $p['estoque'] ?></td>
      <td>
        <form method="post"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button class="btn btn-ghost" name="acao" value="alternar-destaque"><?= $p['destaque'] ? '⭐ sim' : '— não' ?></button>
        </form>
      </td>
      <td>
        <form method="post"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button class="btn btn-ghost" name="acao" value="alternar-ativo"><?= $p['ativo'] ? '✅ ativo' : '⛔ inativo' ?></button>
        </form>
      </td>
      <td>
        <a href="/produto.php?slug=<?= e($p['slug']) ?>" target="_blank" rel="noopener">ver</a> ·
        <form method="post" style="display:inline" onsubmit="return confirm('Excluir este disco de vez?')">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button class="btn btn-ghost" name="acao" value="excluir">excluir</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (!$produtos): ?><p>Nenhum produto. <a href="/admin/produto-editar.php">Cadastre o primeiro disco</a>.</p><?php endif; ?>
</main>
</body>
</html>
