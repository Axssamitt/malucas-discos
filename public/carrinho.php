<?php
require __DIR__ . '/../app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acao = (string) ($_POST['acao'] ?? '');
    $id = (int) ($_POST['produto_id'] ?? 0);
    if ($acao === 'adicionar' && $id > 0) {
        cart_add($id, max(1, (int) ($_POST['quantidade'] ?? 1)));
        flash('Disco adicionado ao carrinho! 🛒');
        redirect('/carrinho.php');
    }
    if ($acao === 'atualizar' && $id > 0) {
        cart_set($id, (int) ($_POST['quantidade'] ?? 0));
        redirect('/carrinho.php');
    }
    if ($acao === 'remover' && $id > 0) {
        cart_set($id, 0);
        redirect('/carrinho.php');
    }
    redirect('/carrinho.php');
}

['itens' => $itens, 'subtotal' => $subtotal] = cart_detalhado();
$tituloPagina = 'Carrinho';
require __DIR__ . '/../app/views/header.php';
?>
<h1>Carrinho</h1>
<?php if (!$itens): ?>
  <div class="vazio">
    <p><strong>Seu carrinho está vazio</strong></p>
    <p><a class="btn" href="/catalogo.php">Ver o catálogo</a></p>
  </div>
<?php else: ?>
  <table>
    <thead><tr><th>Disco</th><th>Preço</th><th>Qtd.</th><th>Total</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($itens as $i): $p = $i['produto']; ?>
      <tr>
        <td><a href="/produto.php?slug=<?= e($p['slug']) ?>"><?= e($p['artista'] . ' — ' . $p['titulo']) ?></a></td>
        <td><?= brl($i['preco']) ?></td>
        <td>
          <form method="post" style="display:flex;gap:6px">
            <?= csrf_field() ?>
            <input type="hidden" name="acao" value="atualizar">
            <input type="hidden" name="produto_id" value="<?= (int) $p['id'] ?>">
            <input type="number" name="quantidade" value="<?= $i['qtd'] ?>" min="0" max="<?= (int) $p['estoque'] ?>"
                   style="width:70px;background:#0f0f0f;border:1px solid var(--borda);color:var(--texto);border-radius:8px;padding:6px">
            <button class="btn btn-ghost" type="submit">OK</button>
          </form>
        </td>
        <td><?= brl($i['total']) ?></td>
        <td>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="acao" value="remover">
            <input type="hidden" name="produto_id" value="<?= (int) $p['id'] ?>">
            <button class="btn btn-ghost" type="submit" aria-label="Remover">✕</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="painel">
    <h2 style="margin-top:0">Calcular frete (Correios)</h2>
    <form id="formFrete" style="display:flex;gap:10px;flex-wrap:wrap">
      <input id="cepFrete" data-mask="cep" inputmode="numeric" placeholder="Seu CEP" aria-label="CEP"
             style="background:#0f0f0f;border:1px solid var(--borda);color:var(--texto);border-radius:10px;padding:11px 14px">
      <button class="btn btn-ghost" type="submit">Calcular</button>
    </form>
    <div id="resultadoFrete"></div>
  </div>

  <p class="resumo">Subtotal: <strong><?= brl($subtotal) ?></strong> <span style="color:var(--muted)">(+ frete no checkout)</span></p>
  <p>
    <a class="btn" href="/checkout.php">Finalizar compra</a>
    <a class="btn btn-ghost" href="/catalogo.php">Continuar comprando</a>
  </p>
<?php endif; ?>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
