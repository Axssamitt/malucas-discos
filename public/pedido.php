<?php
require __DIR__ . '/../app/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$pedido = db_one(
    'SELECT id, cliente_id, nome, email, cep, cidade, uf, subtotal, frete, frete_servico, total,
            status, pagamento_status, codigo_rastreio, criado_em
       FROM pedidos WHERE id = ?',
    [$id]
);
$cliente = cliente_atual();
// Sem login, só mostra o resumo mínimo de quem acabou de comprar (sessão recente via retorno);
// pedidos de cliente logado exigem ser o dono.
if (!$pedido || ($pedido['cliente_id'] && (!$cliente || (int) $cliente['id'] !== (int) $pedido['cliente_id']))) {
    http_response_code(404);
    $tituloPagina = 'Pedido não encontrado';
    require __DIR__ . '/../app/views/header.php';
    echo '<div class="vazio"><h1>Pedido não encontrado</h1><p><a class="btn" href="/catalogo.php">Voltar ao catálogo</a></p></div>';
    require __DIR__ . '/../app/views/footer.php';
    exit;
}
$itens = db_all('SELECT titulo, artista, preco_unitario, quantidade FROM pedido_itens WHERE pedido_id = ?', [$id]);
$retorno = (string) ($_GET['retorno'] ?? '');

$tituloPagina = 'Pedido #' . $id;
require __DIR__ . '/../app/views/header.php';
?>
<h1>Pedido #<?= $id ?></h1>
<?php if ($retorno === 'sucesso' || $pedido['pagamento_status'] === 'aprovado'): ?>
  <div class="flash flash-ok">Pagamento confirmado! 🎉 Já vamos preparar seu envio pelos Correios.</div>
<?php elseif ($retorno === 'pendente'): ?>
  <div class="flash">Pagamento pendente (boleto/Pix aguardando confirmação). Avisaremos por e-mail.</div>
<?php elseif ($retorno === 'falha'): ?>
  <div class="flash flash-erro">O pagamento não foi concluído. Você pode tentar novamente ou falar com a loja.</div>
<?php endif; ?>

<div class="painel">
  <table>
    <?php foreach ($itens as $i): ?>
      <tr><td><?= e($i['artista'] . ' — ' . $i['titulo']) ?> × <?= (int) $i['quantidade'] ?></td>
          <td style="text-align:right"><?= brl((float) $i['preco_unitario'] * (int) $i['quantidade']) ?></td></tr>
    <?php endforeach; ?>
    <tr><td>Frete (<?= e($pedido['frete_servico'] ?: 'Correios') ?>)</td>
        <td style="text-align:right"><?= brl((float) $pedido['frete']) ?></td></tr>
    <tr><td><strong>Total</strong></td><td style="text-align:right"><strong><?= brl((float) $pedido['total']) ?></strong></td></tr>
  </table>
  <p>Status: <strong><?= e(str_replace('_', ' ', $pedido['status'])) ?></strong> ·
     Pagamento: <strong><?= e($pedido['pagamento_status']) ?></strong></p>
  <p>Entrega: <?= e($pedido['cidade'] . '/' . $pedido['uf'] . ' — CEP ' . $pedido['cep']) ?></p>
  <?php if ($pedido['codigo_rastreio']): ?>
    <p>Código de rastreio: <strong><?= e($pedido['codigo_rastreio']) ?></strong>
       (<a href="https://rastreamento.correios.com.br/app/index.php" rel="noopener">rastrear nos Correios</a>)</p>
  <?php endif; ?>
</div>
<p><a class="btn" href="/catalogo.php">Continuar comprando</a></p>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
