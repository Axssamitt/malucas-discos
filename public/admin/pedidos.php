<?php
require __DIR__ . '/../../app/bootstrap.php';
$admin = admin_require();

$status = (string) ($_GET['status'] ?? '');
$where = '1=1';
$params = [];
if ($status !== '') {
    $where = 'status = ?';
    $params = [$status];
}
$pedidos = db_all(
    "SELECT id, nome, email, cidade, uf, total, status, pagamento_status, criado_em
       FROM pedidos WHERE $where ORDER BY id DESC LIMIT 200",
    $params
);
$tituloPagina = 'Pedidos';
require __DIR__ . '/../../app/views/admin-header.php';
?>
<h1>Pedidos</h1>
<div class="chips">
  <a class="chip <?= $status === '' ? 'ativo' : '' ?>" href="/admin/pedidos.php">Todos</a>
  <?php foreach (['aguardando_pagamento', 'pago', 'enviado', 'entregue', 'cancelado'] as $s): ?>
    <a class="chip <?= $status === $s ? 'ativo' : '' ?>" href="/admin/pedidos.php?status=<?= $s ?>"><?= str_replace('_', ' ', $s) ?></a>
  <?php endforeach; ?>
</div>
<table>
  <thead><tr><th>#</th><th>Cliente</th><th>Cidade</th><th>Total</th><th>Status</th><th>Pagamento</th><th>Data</th></tr></thead>
  <tbody>
  <?php foreach ($pedidos as $pd): ?>
    <tr>
      <td><a href="/admin/pedido.php?id=<?= (int) $pd['id'] ?>"><?= (int) $pd['id'] ?></a></td>
      <td><?= e($pd['nome']) ?><br><small style="color:var(--muted)"><?= e($pd['email']) ?></small></td>
      <td><?= e($pd['cidade'] . '/' . $pd['uf']) ?></td>
      <td><?= brl((float) $pd['total']) ?></td>
      <td><?= e(str_replace('_', ' ', $pd['status'])) ?></td>
      <td><?= e($pd['pagamento_status']) ?></td>
      <td><?= e(date('d/m/Y H:i', strtotime($pd['criado_em']))) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (!$pedidos): ?><p>Nenhum pedido neste filtro.</p><?php endif; ?>
</main>
</body>
</html>
