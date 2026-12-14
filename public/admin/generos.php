<?php
require __DIR__ . '/../../app/bootstrap.php';
$admin = admin_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acao = (string) ($_POST['acao'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if ($acao === 'criar') {
        $nome = trim((string) ($_POST['nome'] ?? ''));
        if ($nome !== '' && !db_one('SELECT id FROM generos WHERE nome = ?', [$nome])) {
            $ordem = (int) (db_one('SELECT COALESCE(MAX(ordem),0) m FROM generos')['m'] ?? 0) + 1;
            db_exec('INSERT INTO generos (nome, slug, ordem) VALUES (?, ?, ?)', [$nome, slugify($nome), $ordem]);
            flash('Gênero criado.');
        }
    } elseif ($acao === 'alternar' && $id > 0) {
        db_exec('UPDATE generos SET ativo = 1 - ativo WHERE id = ?', [$id]);
    } elseif ($acao === 'excluir' && $id > 0) {
        db_exec('DELETE FROM generos WHERE id = ?', [$id]);
        flash('Gênero excluído (os discos continuam na loja).');
    }
    redirect('/admin/generos.php');
}

$generos = db_all(
    'SELECT g.id, g.nome, g.slug, g.ativo, COUNT(pg.produto_id) AS discos
       FROM generos g LEFT JOIN produto_generos pg ON pg.genero_id = g.id
      GROUP BY g.id, g.nome, g.slug, g.ativo ORDER BY g.ordem, g.nome'
);
$tituloPagina = 'Gêneros';
require __DIR__ . '/../../app/views/admin-header.php';
?>
<h1>Gêneros</h1>
<form method="post" class="filtros">
  <?= csrf_field() ?>
  <input name="nome" placeholder="Novo gênero (ex.: Jazz)" required>
  <button class="btn" name="acao" value="criar">Adicionar</button>
</form>
<table>
  <thead><tr><th>Gênero</th><th>Discos</th><th>Visível</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($generos as $g): ?>
    <tr>
      <td><?= (GENERO_EMOJI[$g['nome']] ?? '💿') . ' ' . e($g['nome']) ?></td>
      <td><?= (int) $g['discos'] ?></td>
      <td>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
          <button class="btn btn-ghost" name="acao" value="alternar"><?= $g['ativo'] ? '✅ sim' : '⛔ não' ?></button>
        </form>
      </td>
      <td>
        <form method="post" onsubmit="return confirm('Excluir este gênero?')"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
          <button class="btn btn-ghost" name="acao" value="excluir">excluir</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</main>
</body>
</html>
