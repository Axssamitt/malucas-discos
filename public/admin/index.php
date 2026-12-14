<?php
require __DIR__ . '/../../app/bootstrap.php';
$admin = admin_require();

$stats = [
    'Produtos ativos'   => (int) db_one('SELECT COUNT(*) n FROM produtos WHERE ativo = 1')['n'],
    'Sem estoque'       => (int) db_one('SELECT COUNT(*) n FROM produtos WHERE ativo = 1 AND estoque <= 0')['n'],
    'Pedidos (total)'   => (int) db_one('SELECT COUNT(*) n FROM pedidos')['n'],
    'Aguardando envio'  => (int) db_one("SELECT COUNT(*) n FROM pedidos WHERE status = 'pago'")['n'],
];
$receita = (float) (db_one("SELECT COALESCE(SUM(total),0) s FROM pedidos WHERE pagamento_status = 'aprovado'")['s'] ?? 0);
$ultimos = db_all('SELECT id, nome, total, status, pagamento_status, criado_em FROM pedidos ORDER BY id DESC LIMIT 10');

$tituloPagina = 'Painel';
require __DIR__ . '/../../app/views/admin-header.php';
?>
<h1>Painel</h1>
<div class="stats">
  <?php foreach ($stats as $rotulo => $valor): ?>
    <div class="stat"><strong><?= $valor ?></strong><?= e($rotulo) ?></div>
  <?php endforeach; ?>
  <div class="stat"><strong><?= brl($receita) ?></strong>Receita (pagamentos aprovados)</div>
</div>

<h2>Últimos pedidos</h2>
<?php if ($ultimos): ?>
<table>
  <thead><tr><th>#</th><th>Cliente</th><th>Total</th><th>Status</th><th>Pagamento</th><th>Data</th></tr></thead>
  <tbody>
  <?php foreach ($ultimos as $pd): ?>
    <tr>
      <td><a href="/admin/pedido.php?id=<?= (int) $pd['id'] ?>"><?= (int) $pd['id'] ?></a></td>
      <td><?= e($pd['nome']) ?></td>
      <td><?= brl((float) $pd['total']) ?></td>
      <td><?= e(str_replace('_', ' ', $pd['status'])) ?></td>
      <td><?= e($pd['pagamento_status']) ?></td>
      <td><?= e(date('d/m/Y H:i', strtotime($pd['criado_em']))) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php else: ?>
  <p>Nenhum pedido ainda.</p>
<?php endif; ?>
</main>
</body>
</html>
