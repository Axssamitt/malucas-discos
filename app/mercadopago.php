<?php
declare(strict_types=1);

/**
 * Mercado Pago Checkout Pro — Pix, cartão e boleto, sem mensalidade
 * (só taxa por venda). Docs: https://www.mercadopago.com.br/developers
 * Credenciais no .env: MP_ACCESS_TOKEN, MP_PUBLIC_KEY, MP_WEBHOOK_SECRET.
 */

function mp_configurado(): bool
{
    return md_config()['mp_access_token'] !== '';
}

function mp_request(string $method, string $path, ?array $body = null): ?array
{
    $ch = curl_init('https://api.mercadopago.com' . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . md_config()['mp_access_token'],
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => $body === null ? null : json_encode($body),
    ]);
    $res = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($res === false || $code >= 400) {
        error_log("MercadoPago $method $path -> HTTP $code: " . (string) $res);
        return null;
    }
    return json_decode((string) $res, true);
}

/**
 * Cria a preferência de pagamento de um pedido e devolve a URL do checkout
 * (init_point), ou null em caso de erro/sem configuração.
 */
function mp_criar_preferencia(array $pedido, array $itens): ?string
{
    if (!mp_configurado()) {
        return null;
    }
    $base = md_config()['app_url'];
    $mpItens = [];
    foreach ($itens as $i) {
        $mpItens[] = [
            'id'          => (string) $i['produto_id'],
            'title'       => mb_substr($i['titulo'] . ' — ' . $i['artista'], 0, 120),
            'quantity'    => (int) $i['quantidade'],
            'unit_price'  => round((float) $i['preco_unitario'], 2),
            'currency_id' => 'BRL',
        ];
    }
    if ((float) $pedido['frete'] > 0) {
        $mpItens[] = [
            'id' => 'frete', 'title' => 'Frete (' . ($pedido['frete_servico'] ?: 'Correios') . ')',
            'quantity' => 1, 'unit_price' => round((float) $pedido['frete'], 2), 'currency_id' => 'BRL',
        ];
    }
    $pref = mp_request('POST', '/checkout/preferences', [
        'items'              => $mpItens,
        'external_reference' => 'pedido-' . $pedido['id'],
        'payer'              => ['name' => $pedido['nome'], 'email' => $pedido['email']],
        'back_urls'          => [
            'success' => $base . '/pedido.php?id=' . $pedido['id'] . '&retorno=sucesso',
            'pending' => $base . '/pedido.php?id=' . $pedido['id'] . '&retorno=pendente',
            'failure' => $base . '/pedido.php?id=' . $pedido['id'] . '&retorno=falha',
        ],
        'auto_return'        => 'approved',
        'notification_url'   => $base . '/webhook-mercadopago.php',
        'statement_descriptor' => 'MALUCAS DISCOS',
    ]);
    if (!$pref || empty($pref['init_point'])) {
        return null;
    }
    db_exec('UPDATE pedidos SET mp_preference_id = ? WHERE id = ?', [$pref['id'] ?? null, $pedido['id']]);
    return (string) $pref['init_point'];
}

/** Consulta um pagamento na API (nunca confie só no corpo do webhook). */
function mp_consultar_pagamento(string $paymentId): ?array
{
    if (!mp_configurado() || !ctype_digit($paymentId)) {
        return null;
    }
    return mp_request('GET', '/v1/payments/' . $paymentId);
}

/**
 * Valida a assinatura x-signature do webhook (HMAC-SHA256 do manifesto
 * "id:<data.id>;request-id:<x-request-id>;ts:<ts>;" com MP_WEBHOOK_SECRET).
 * Sem segredo configurado, retorna true — mas o chamador DEVE reconsultar
 * o pagamento na API e conferir external_reference e valor (feito no webhook).
 */
function mp_assinatura_valida(?string $dataId): bool
{
    $secret = md_config()['mp_webhook_secret'];
    if ($secret === '') {
        return true;
    }
    $sig = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
    $requestId = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
    $ts = $v1 = null;
    foreach (explode(',', $sig) as $parte) {
        [$k, $v] = array_pad(explode('=', trim($parte), 2), 2, '');
        if ($k === 'ts') $ts = $v;
        if ($k === 'v1') $v1 = $v;
    }
    if (!$ts || !$v1) {
        return false;
    }
    $manifest = '';
    if ($dataId !== null && $dataId !== '') {
        $manifest .= 'id:' . strtolower($dataId) . ';';
    }
    if ($requestId !== '') {
        $manifest .= 'request-id:' . $requestId . ';';
    }
    $manifest .= 'ts:' . $ts . ';';
    return hash_equals(hash_hmac('sha256', $manifest, $secret), $v1);
}
