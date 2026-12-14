<?php
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/mailer.php';
$admin = admin_require();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$pedido = db_one(
    'SELECT id, nome, email, telefone, cpf, cep, endereco, numero, complemento, bairro, cidade, uf,
            subtotal, frete, frete_servico, total, status, pagamento_status, codigo_rastreio,
            mp_preference_id, mp_payment_id, criado_em
       FROM pedidos WHERE id = ?', [$id]);
if (!$pedido) {
    flash('Pedido não encontrado.', 'erro');
    redirect('/admin/pedidos.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $status = (string) ($_POST['status'] ?? $pedido['status']);
    $rastreio = trim((string) ($_POST['codigo_rastreio'] ?? '')) ?: null;
    if (!in_array($status, ['aguardando_pagamento', 'pago', 'enviado', 'entregue', 'cancelado'], true)) {
        $status = $pedido['status'];
    }
    db_exec('UPDATE pedidos SET status = ?, codigo_rastreio = ? WHERE id = ?', [$status, $rastreio, $id]);
    if ($status === 'enviado' && $pedido['status'] !== 'enviado') {
        email_pedido($pedido, 'Pedido enviado',
            'Seu pedido foi postado nos Correios!' . ($rastreio ? " Código de rastreio: $rastreio" : ''));
    }
    flash('Pedido atualizado.');
    redirect('/admin/pedido.php?id=' . $id);
}

$itens = db_all('SELECT titulo, artista, preco_unitario, quantidade FROM pedido_itens WHERE pedido_id = ?', [$id]);
$tituloPagina = 'Pedido #' . $id;
require __DIR__ . '/../../app/views/admin-header.php';
?>
<h1>Pedido #<?= $id ?></h1>
<div class="painel">
  <p><strong><?= e($pedido['nome']) ?></strong> · <?= e($pedido['email']) ?>
     <?php if ($pedido['telefone']): ?> · <?= e($pedido['telefone']) ?><?php endif; ?>
     <?php if ($pedido['cpf']): ?> · CPF <?= e($pedido['cpf']) ?><?php endif; ?></p>
  <p>Entrega: <?= e("{$pedido['endereco']}, {$pedido['numero']}" . ($pedido['complemento'] ? " - {$pedido['complemento']}" : '')
        . " — {$pedido['bairro']}, {$pedido['cidade']}/{$pedido['uf']} — CEP {$pedido['cep']}") ?></p>
  <table>
    <?php foreach ($itens as $i): ?>
      <tr><td><?= e($i['artista'] . ' — ' . $i['titulo']) ?> × <?= (int) $i['quantidade'] ?></td>
          <td style="text-align:right"><?= brl((float) $i['preco_unitario'] * (int) $i['quantidade']) ?></td></tr>
    <?php endforeach; ?>
    <tr><td>Frete (<?= e($pedido['frete_servico'] ?: '—') ?>)</td>
        <td style="text-align:right"><?= brl((float) $pedido['frete']) ?></td></tr>
    <tr><td><strong>Total</strong></td><td style="text-align:right"><strong><?= brl((float) $pedido['total']) ?></strong></td></tr>
  </table>
  <p>Pagamento: <strong><?= e($pedido['pagamento_status']) ?></strong>
     <?php if ($pedido['mp_payment_id']): ?>(Mercado Pago #<?= e($pedido['mp_payment_id']) ?>)<?php endif; ?>
     · <?= e(date('d/m/Y H:i', strtotime($pedido['criado_em']))) ?></p>
</div>

<form method="post" class="painel">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="form-grid">
    <div class="campo"><label>Status do pedido</label>
      <select name="status">
        <?php foreach (['aguardando_pagamento', 'pago', 'enviado', 'entregue', 'cancelado'] as $s): ?>
          <option value="<?= $s ?>" <?= $pedido['status'] === $s ? 'selected' : '' ?>><?= str_replace('_', ' ', $s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="campo"><label>Código de rastreio (Correios/Melhor Envio)</label>
      <input name="codigo_rastreio" value="<?= e($pedido['codigo_rastreio'] ?? '') ?>" placeholder="Ex.: AA123456789BR"></div>
  </div>
  <p style="color:var(--muted)">Ao marcar como <strong>enviado</strong>, o cliente recebe e-mail com o rastreio.
  Compre a etiqueta no painel do Melhor Envio usando os dados de entrega acima.</p>
  <button class="btn" type="submit">Salvar</button>
  <a class="btn btn-ghost" href="/admin/pedidos.php">Voltar</a>
</form>
</main>
</body>
</html>
