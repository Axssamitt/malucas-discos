<?php
require __DIR__ . '/../../app/bootstrap.php';
$admin = admin_require();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$produto = $id > 0 ? db_one(
    'SELECT id, slug, titulo, artista, ano, selo, condicao, formato, descricao, tracklist,
            preco, preco_promocional, estoque, destaque, ativo, peso_g, largura_cm, altura_cm, comprimento_cm
       FROM produtos WHERE id = ?', [$id]) : null;
$erro = null;

function numero_br(string $v): float
{
    return (float) str_replace(',', '.', str_replace('.', '', trim($v)));
}

/** Upload validado: imagem real, máx. 5 MB, nome aleatório. Retorna nome do arquivo ou null. */
function salvar_upload(array $arquivo): ?string
{
    if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($arquivo['size'] ?? 0) > 5 * 1024 * 1024) {
        return null;
    }
    $mime = mime_content_type($arquivo['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null || getimagesize($arquivo['tmp_name']) === false) {
        return null;
    }
    $nome = bin2hex(random_bytes(16)) . '.' . $ext;
    $destino = __DIR__ . '/../uploads/' . $nome;
    if (!is_dir(dirname($destino))) {
        mkdir(dirname($destino), 0755, true);
    }
    return move_uploaded_file($arquivo['tmp_name'], $destino) ? $nome : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acao = (string) ($_POST['acao'] ?? 'salvar');

    if ($acao === 'excluir-imagem' && $produto) {
        $imgId = (int) ($_POST['imagem_id'] ?? 0);
        $img = db_one('SELECT arquivo FROM produto_imagens WHERE id = ? AND produto_id = ?', [$imgId, $id]);
        if ($img) {
            @unlink(__DIR__ . '/../uploads/' . basename($img['arquivo']));
            db_exec('DELETE FROM produto_imagens WHERE id = ?', [$imgId]);
        }
        redirect('/admin/produto-editar.php?id=' . $id);
    }

    $dados = [
        'titulo'    => trim((string) ($_POST['titulo'] ?? '')),
        'artista'   => trim((string) ($_POST['artista'] ?? '')),
        'ano'       => ($_POST['ano'] ?? '') !== '' ? (int) $_POST['ano'] : null,
        'selo'      => trim((string) ($_POST['selo'] ?? '')) ?: null,
        'condicao'  => trim((string) ($_POST['condicao'] ?? '')) ?: null,
        'formato'   => trim((string) ($_POST['formato'] ?? 'LP 12"')) ?: null,
        'descricao' => trim((string) ($_POST['descricao'] ?? '')) ?: null,
        'tracklist' => trim((string) ($_POST['tracklist'] ?? '')) ?: null,
        'preco'     => numero_br((string) ($_POST['preco'] ?? '0')),
        'preco_promocional' => ($_POST['preco_promocional'] ?? '') !== '' ? numero_br((string) $_POST['preco_promocional']) : null,
        'estoque'   => max(0, (int) ($_POST['estoque'] ?? 0)),
        'destaque'  => isset($_POST['destaque']) ? 1 : 0,
        'ativo'     => isset($_POST['ativo']) ? 1 : 0,
        'peso_g'    => max(1, (int) ($_POST['peso_g'] ?? 400)),
        'largura_cm'     => max(1, (float) str_replace(',', '.', (string) ($_POST['largura_cm'] ?? 33))),
        'altura_cm'      => max(1, (float) str_replace(',', '.', (string) ($_POST['altura_cm'] ?? 3))),
        'comprimento_cm' => max(1, (float) str_replace(',', '.', (string) ($_POST['comprimento_cm'] ?? 33))),
    ];

    if ($dados['titulo'] === '' || $dados['artista'] === '' || $dados['preco'] <= 0) {
        $erro = 'Preencha título, artista e preço maior que zero.';
    } else {
        $slugBase = slugify($dados['artista'] . '-' . $dados['titulo']);
        $slug = $slugBase;
        $n = 2;
        while (($existe = db_one('SELECT id FROM produtos WHERE slug = ?', [$slug])) && (int) $existe['id'] !== $id) {
            $slug = $slugBase . '-' . $n++;
        }
        $colunas = array_keys($dados);
        if ($produto) {
            $set = implode(', ', array_map(fn ($c) => "$c = ?", $colunas));
            db_exec("UPDATE produtos SET slug = ?, $set WHERE id = ?", array_merge([$slug], array_values($dados), [$id]));
        } else {
            $placeholders = implode(',', array_fill(0, count($colunas) + 1, '?'));
            db_exec('INSERT INTO produtos (slug, ' . implode(',', $colunas) . ") VALUES ($placeholders)",
                array_merge([$slug], array_values($dados)));
            $id = db_last_id();
        }

        // Gêneros (muitos-para-muitos)
        db_exec('DELETE FROM produto_generos WHERE produto_id = ?', [$id]);
        foreach ((array) ($_POST['generos'] ?? []) as $generoId) {
            db_exec('INSERT INTO produto_generos (produto_id, genero_id) VALUES (?, ?)', [$id, (int) $generoId]);
        }

        // Fotos novas
        if (!empty($_FILES['fotos']['name'][0])) {
            $ordem = (int) (db_one('SELECT COALESCE(MAX(ordem),0) m FROM produto_imagens WHERE produto_id = ?', [$id])['m'] ?? 0);
            foreach ($_FILES['fotos']['name'] as $i => $nomeOriginal) {
                $nome = salvar_upload([
                    'error' => $_FILES['fotos']['error'][$i],
                    'size' => $_FILES['fotos']['size'][$i],
                    'tmp_name' => $_FILES['fotos']['tmp_name'][$i],
                ]);
                if ($nome) {
                    db_exec('INSERT INTO produto_imagens (produto_id, arquivo, ordem) VALUES (?, ?, ?)',
                        [$id, $nome, ++$ordem]);
                } else {
                    flash('Uma foto foi recusada (use JPG/PNG/WebP até 5 MB).', 'erro');
                }
            }
        }
        flash('Disco salvo! 💿');
        redirect('/admin/produto-editar.php?id=' . $id);
    }
    $produto = array_merge($produto ?? [], $dados, ['id' => $id]);
}

$generos = db_all('SELECT id, nome FROM generos WHERE ativo = 1 ORDER BY ordem, nome');
$generosDoProduto = $id > 0
    ? array_column(db_all('SELECT genero_id FROM produto_generos WHERE produto_id = ?', [$id]), 'genero_id')
    : [];
$imagens = $id > 0 ? db_all('SELECT id, arquivo FROM produto_imagens WHERE produto_id = ? ORDER BY ordem, id', [$id]) : [];
$p = $produto ?? [];
$valor = fn (string $k, string $padrao = '') => e((string) ($p[$k] ?? $padrao));

$tituloPagina = $id > 0 ? 'Editar disco' : 'Novo disco';
require __DIR__ . '/../../app/views/admin-header.php';
?>
<h1><?= $id > 0 ? 'Editar disco' : 'Novo disco' ?></h1>
<?php if ($erro): ?><div class="flash flash-erro"><?= e($erro) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="painel">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <div class="form-grid">
    <div class="campo"><label>Artista *</label><input name="artista" required value="<?= $valor('artista') ?>"></div>
    <div class="campo"><label>Título do disco *</label><input name="titulo" required value="<?= $valor('titulo') ?>"></div>
    <div class="campo"><label>Preço (R$) *</label><input name="preco" required inputmode="decimal"
        value="<?= isset($p['preco']) ? number_format((float) $p['preco'], 2, ',', '.') : '' ?>"></div>
    <div class="campo"><label>Preço promocional (R$, opcional)</label><input name="preco_promocional" inputmode="decimal"
        value="<?= !empty($p['preco_promocional']) ? number_format((float) $p['preco_promocional'], 2, ',', '.') : '' ?>"></div>
    <div class="campo"><label>Estoque</label><input type="number" name="estoque" min="0" value="<?= $valor('estoque', '1') ?>"></div>
    <div class="campo"><label>Ano</label><input type="number" name="ano" value="<?= $valor('ano') ?>"></div>
    <div class="campo"><label>Selo</label><input name="selo" value="<?= $valor('selo') ?>"></div>
    <div class="campo"><label>Formato</label><input name="formato" value="<?= $valor('formato', 'LP 12"') ?>"></div>
    <div class="campo"><label>Condição (ex.: Usado — capa VG+, mídia NM)</label><input name="condicao" value="<?= $valor('condicao') ?>"></div>
  </div>

  <div class="campo"><label>Descrição</label><textarea name="descricao" rows="4"><?= $valor('descricao') ?></textarea></div>
  <div class="campo"><label>Faixas (uma por linha)</label><textarea name="tracklist" rows="6"><?= $valor('tracklist') ?></textarea></div>

  <div class="campo"><label>Gêneros</label>
    <div class="chips">
      <?php foreach ($generos as $g): ?>
        <label class="chip"><input type="checkbox" name="generos[]" value="<?= (int) $g['id'] ?>"
          <?= in_array($g['id'], $generosDoProduto) ? 'checked' : '' ?>> <?= e($g['nome']) ?></label>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="campo"><label>Fotos (JPG/PNG/WebP, até 5 MB cada — a primeira é a capa)</label>
    <input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple></div>
  <?php if ($imagens): ?>
    <div class="miniaturas">
      <?php foreach ($imagens as $img): ?>
        <span>
          <img src="/uploads/<?= e(basename($img['arquivo'])) ?>" alt="">
          <button class="btn btn-ghost" type="submit" name="acao" value="excluir-imagem"
                  formaction="?id=<?= $id ?>" onclick="this.form.imagem_id.value=<?= (int) $img['id'] ?>">✕</button>
        </span>
      <?php endforeach; ?>
    </div>
    <input type="hidden" name="imagem_id" value="">
  <?php endif; ?>

  <h2>Envio (para cotar o frete)</h2>
  <div class="form-grid">
    <div class="campo"><label>Peso embalado (g)</label><input type="number" name="peso_g" value="<?= $valor('peso_g', '400') ?>"></div>
    <div class="campo"><label>Largura (cm)</label><input name="largura_cm" value="<?= $valor('largura_cm', '33') ?>"></div>
    <div class="campo"><label>Altura (cm)</label><input name="altura_cm" value="<?= $valor('altura_cm', '3') ?>"></div>
    <div class="campo"><label>Comprimento (cm)</label><input name="comprimento_cm" value="<?= $valor('comprimento_cm', '33') ?>"></div>
  </div>

  <p>
    <label><input type="checkbox" name="destaque" <?= !empty($p['destaque']) ? 'checked' : '' ?>> Destaque na página inicial</label><br>
    <label><input type="checkbox" name="ativo" <?= ($p['ativo'] ?? 1) ? 'checked' : '' ?>> Ativo na loja</label>
  </p>
  <button class="btn" type="submit" name="acao" value="salvar">Salvar disco</button>
  <a class="btn btn-ghost" href="/admin/produtos.php">Voltar</a>
</form>
</main>
</body>
</html>
