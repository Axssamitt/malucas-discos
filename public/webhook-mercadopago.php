<?php
/**
 * Webhook do Mercado Pago: confirma pagamento, baixa estoque (uma única vez)
 * e avisa cliente/loja por e-mail. Sempre reconsulta o pagamento na API e
 * confere external_reference + valor antes de aprovar qualquer coisa.
 */
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/mercadopago.php';
require __DIR__ . '/../app/mailer.php';

$corpo = json_decode((string) file_get_contents('php://input'), true) ?: [];
$dataId = (string) ($corpo['data']['id'] ?? $_GET['data_id'] ?? $_GET['id'] ?? '');
$tipo = (string) ($corpo['type'] ?? $_GET['type'] ?? $_GET['topic'] ?? '');

if ($tipo !== 'payment' || $dataId === '') {
    http_response_code(200);
    exit('ok');
}
if (!mp_assinatura_valida($dataId)) {
    http_response_code(401);
    exit('assinatura inválida');
}

$pagamento = mp_consultar_pagamento($dataId);
if (!$pagamento) {
    http_response_code(200); // não adianta o MP reenviar se a consulta falhou por config
    exit('ok');
}

$ref = (string) ($pagamento['external_reference'] ?? '');
if (!preg_match('/^pedido-(\d+)$/', $ref, $m)) {
    http_response_code(200);
    exit('ok');
}
$pedido = db_one('SELECT id, nome, email, total, status, pagamento_status FROM pedidos WHERE id = ?', [(int) $m[1]]);
if (!$pedido) {
    http_response_code(200);
    exit('ok');
}

// Confere o valor pago contra o total do pedido (tolerância de 1 centavo).
if (abs((float) ($pagamento['transaction_amount'] ?? 0) - (float) $pedido['total']) > 0.01) {
    error_log("Webhook MP: valor divergente no pedido {$pedido['id']}");
    http_response_code(200);
    exit('ok');
}

$statusMp = (string) ($pagamento['status'] ?? '');
$mapa = ['approved' => 'aprovado', 'pending' => 'pendente', 'in_process' => 'pendente',
         'rejected' => 'recusado', 'cancelled' => 'cancelado', 'refunded' => 'estornado'];
$novoPagamento = $mapa[$statusMp] ?? 'pendente';

if ($novoPagamento === 'aprovado' && $pedido['pagamento_status'] !== 'aprovado') {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Transição guardada: só baixa estoque quem vencer a corrida (idempotente).
        $afetados = db_exec(
            "UPDATE pedidos SET pagamento_status = 'aprovado', status = 'pago', mp_payment_id = ?
              WHERE id = ? AND pagamento_status <> 'aprovado'",
            [$dataId, $pedido['id']]
        );
        if ($afetados === 1) {
            foreach (db_all('SELECT produto_id, quantidade FROM pedido_itens WHERE pedido_id = ?', [$pedido['id']]) as $item) {
                if ($item['produto_id']) {
                    db_exec('UPDATE produtos SET estoque = CASE WHEN estoque - ? < 0 THEN 0 ELSE estoque - ? END WHERE id = ?',
                        [(int) $item['quantidade'], (int) $item['quantidade'], (int) $item['produto_id']]);
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        error_log('Webhook MP: ' . $ex->getMessage());
        http_response_code(500); // MP reenvia depois
        exit('erro');
    }
    email_pedido($pedido, 'Pagamento confirmado', 'Pagamento confirmado! Seu pedido entrou na fila de envio pelos Correios.');
} elseif ($pedido['pagamento_status'] !== 'aprovado') {
    db_exec('UPDATE pedidos SET pagamento_status = ?, mp_payment_id = ? WHERE id = ?',
        [$novoPagamento, $dataId, $pedido['id']]);
}

http_response_code(200);
echo 'ok';
