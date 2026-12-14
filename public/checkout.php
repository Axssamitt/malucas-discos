<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/frete.php';
require __DIR__ . '/../app/mercadopago.php';
require __DIR__ . '/../app/mailer.php';

['itens' => $itens, 'subtotal' => $subtotal] = cart_detalhado();
if (!$itens) {
    flash('Seu carrinho está vazio.', 'erro');
    redirect('/catalogo.php');
}
$cliente = cliente_atual();
$opcoesFrete = [];
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!rate_limit('checkout', 10, 600)) {
        $erro = 'Muitas tentativas. Aguarde alguns minutos.';
    } else {
        $cep = preg_replace('/\D/', '', (string) ($_POST['cep'] ?? ''));
        $opcoesFrete = strlen($cep) === 8 ? frete_cotar($cep, $itens) : [];

        if (($_POST['acao'] ?? '') === 'finalizar') {
            $nome = trim((string) ($_POST['nome'] ?? ''));
            $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
            $telefone = trim((string) ($_POST['telefone'] ?? ''));
            $endereco = trim((string) ($_POST['endereco'] ?? ''));
            $numero = trim((string) ($_POST['numero'] ?? ''));
            $bairro = trim((string) ($_POST['bairro'] ?? ''));
            $cidade = trim((string) ($_POST['cidade'] ?? ''));
            $uf = strtoupper(trim((string) ($_POST['uf'] ?? '')));

            if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($cep) !== 8
                || $endereco === '' || $numero === '' || $cidade === '' || strlen($uf) !== 2) {
                $erro = 'Preencha nome, e-mail válido, CEP e endereço completo.';
            } else {
                // Frete sempre recotado no servidor; o cliente só escolhe o índice.
                $idx = (int) ($_POST['frete_opcao'] ?? 0);
                $frete = $opcoesFrete[$idx] ?? ($opcoesFrete[0] ?? null);
                $valorFrete = $frete ? (float) $frete['preco'] : 0.0;
                $servicoFrete = $frete ? ($frete['empresa'] . ' ' . $frete['servico']) : 'A combinar';
                $total = $subtotal + $valorFrete;

                $pdo = db();
                $pdo->beginTransaction();
                try {
                    db_exec(
                        'INSERT INTO pedidos (cliente_id, nome, email, telefone, cpf, cep, endereco, numero,
                            complemento, bairro, cidade, uf, subtotal, frete, frete_servico, total, status, pagamento_status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [
                            $cliente['id'] ?? null, $nome, $email, $telefone,
                            preg_replace('/\D/', '', (string) ($_POST['cpf'] ?? '')) ?: null,
                            $cep, $endereco, $numero, trim((string) ($_POST['complemento'] ?? '')) ?: null,
                            $bairro, $cidade, $uf, $subtotal, $valorFrete, $servicoFrete, $total,
                            'aguardando_pagamento', 'pendente',
                        ]
                    );
                    $pedidoId = db_last_id();
                    $itensPedido = [];
                    foreach ($itens as $i) {
                        $p = $i['produto'];
                        db_exec(
                            'INSERT INTO pedido_itens (pedido_id, produto_id, titulo, artista, preco_unitario, quantidade)
                             VALUES (?, ?, ?, ?, ?, ?)',
                            [$pedidoId, $p['id'], $p['titulo'], $p['artista'], $i['preco'], $i['qtd']]
                        );
                        $itensPedido[] = ['produto_id' => $p['id'], 'titulo' => $p['titulo'],
                                          'artista' => $p['artista'], 'preco_unitario' => $i['preco'],
                                          'quantidade' => $i['qtd']];
                    }
                    $pdo->commit();
                } catch (Throwable $ex) {
                    $pdo->rollBack();
                    error_log('Checkout: ' . $ex->getMessage());
                    $erro = 'Não foi possível criar o pedido. Tente novamente.';
                    $pedidoId = null;
                }

                if (!empty($pedidoId)) {
                    $pedido = db_one('SELECT id, nome, email, frete, frete_servico, total FROM pedidos WHERE id = ?', [$pedidoId]);
                    cart_clear();
                    email_pedido($pedido, 'Pedido recebido', 'Recebemos seu pedido! Assim que o pagamento for confirmado, preparamos o envio pelos Correios.');
                    $urlPagamento = mp_criar_preferencia($pedido, $itensPedido);
                    if ($urlPagamento) {
                        redirect($urlPagamento); // Mercado Pago: Pix, cartão ou boleto
                    }
                    flash('Pedido #' . $pedidoId . ' criado! O pagamento online ainda não está ativo — a loja entrará em contato para concluir.');
                    redirect('/pedido.php?id=' . $pedidoId);
                }
            }
        }
    }
}

$tituloPagina = 'Finalizar compra';
require __DIR__ . '/../app/views/header.php';
$v = fn (string $k) => old($k, (string) ($cliente[$k] ?? ''));
?>
<h1>Finalizar compra</h1>
<?php if ($erro): ?><div class="flash flash-erro"><?= e($erro) ?></div><?php endif; ?>

<div class="painel">
  <h2 style="margin-top:0">Resumo</h2>
  <table>
    <?php foreach ($itens as $i): ?>
      <tr><td><?= e($i['produto']['artista'] . ' — ' . $i['produto']['titulo']) ?> × <?= $i['qtd'] ?></td>
          <td style="text-align:right"><?= brl($i['total']) ?></td></tr>
    <?php endforeach; ?>
    <tr><td>Subtotal</td><td style="text-align:right"><strong><?= brl($subtotal) ?></strong></td></tr>
  </table>
  <p style="color:var(--muted)">Frete calculado pelo CEP abaixo (Correios PAC/SEDEX via Melhor Envio). Pagamento via Pix, cartão ou boleto no Mercado Pago.</p>
</div>

<form method="post">
  <?= csrf_field() ?>
  <h2>Seus dados</h2>
  <div class="form-grid">
    <div class="campo"><label for="nome">Nome completo *</label><input id="nome" name="nome" required value="<?= $v('nome') ?>"></div>
    <div class="campo"><label for="email">E-mail *</label><input id="email" type="email" name="email" required value="<?= $v('email') ?>"></div>
    <div class="campo"><label for="telefone">Telefone/WhatsApp</label><input id="telefone" name="telefone" value="<?= $v('telefone') ?>"></div>
    <div class="campo"><label for="cpf">CPF (para a etiqueta dos Correios)</label><input id="cpf" name="cpf" inputmode="numeric" value="<?= $v('cpf') ?>"></div>
  </div>

  <h2>Entrega</h2>
  <div class="form-grid">
    <div class="campo"><label for="cep">CEP *</label>
      <input id="cep" name="cep" data-mask="cep" inputmode="numeric" required value="<?= $v('cep') ?>"></div>
    <div class="campo"><label>&nbsp;</label>
      <button class="btn btn-ghost" type="submit" name="acao" value="cotar">Calcular frete</button></div>
    <div class="campo"><label for="endereco">Endereço *</label><input id="endereco" name="endereco" required value="<?= $v('endereco') ?>"></div>
    <div class="campo"><label for="numero">Número *</label><input id="numero" name="numero" required value="<?= $v('numero') ?>"></div>
    <div class="campo"><label for="complemento">Complemento</label><input id="complemento" name="complemento" value="<?= $v('complemento') ?>"></div>
    <div class="campo"><label for="bairro">Bairro</label><input id="bairro" name="bairro" value="<?= $v('bairro') ?>"></div>
    <div class="campo"><label for="cidade">Cidade *</label><input id="cidade" name="cidade" required value="<?= $v('cidade') ?>"></div>
    <div class="campo"><label for="uf">UF *</label><input id="uf" name="uf" maxlength="2" required value="<?= $v('uf') ?>"></div>
  </div>

  <?php if ($opcoesFrete): ?>
    <div class="painel">
      <h2 style="margin-top:0">Opções de envio</h2>
      <?php foreach ($opcoesFrete as $idx => $o): ?>
        <label style="display:block;margin:8px 0">
          <input type="radio" name="frete_opcao" value="<?= $idx ?>" <?= $idx === 0 ? 'checked' : '' ?>>
          <?= e($o['empresa'] . ' ' . $o['servico']) ?> — <strong><?= brl($o['preco']) ?></strong>
          <?php if ($o['prazo']): ?>(<?= $o['prazo'] ?> dias úteis)<?php endif; ?>
        </label>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <p><button class="btn" type="submit" name="acao" value="finalizar">Pagar com Mercado Pago (Pix, cartão ou boleto)</button></p>
</form>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
