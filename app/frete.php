<?php
declare(strict_types=1);

/**
 * Frete via Melhor Envio (conta gratuita; cotação Correios PAC/SEDEX,
 * Jadlog etc. com desconto, sem contrato com os Correios).
 * Docs: https://docs.melhorenvio.com.br — POST /api/v2/me/shipment/calculate
 * Token pessoal gratuito: painel Melhor Envio > Integrações > Permissões
 * de acesso > gerar token com permissão "shipping-calculate" (vale 30 dias).
 * Sem token: usa FRETE_FIXO do .env como fallback.
 */

/**
 * @param array $itens itens de cart_detalhado()['itens']
 * @return array<int, array{servico:string, empresa:string, preco:float, prazo:int}>
 */
function frete_cotar(string $cepDestino, array $itens): array
{
    $c = md_config();
    $cepDestino = preg_replace('/\D/', '', $cepDestino);
    if (strlen($cepDestino) !== 8 || !$itens) {
        return [];
    }
    if ($c['me_token'] === '' || $c['cep_origem'] === '') {
        return $c['frete_fixo'] > 0
            ? [['servico' => 'Correios (valor fixo)', 'empresa' => 'Correios', 'preco' => $c['frete_fixo'], 'prazo' => 7]]
            : [];
    }

    $produtos = [];
    foreach ($itens as $i) {
        $p = $i['produto'];
        $produtos[] = [
            'id'              => (string) $p['id'],
            'width'           => max(1, (int) ceil((float) ($p['largura_cm'] ?: 33))),
            'height'          => max(1, (int) ceil((float) ($p['altura_cm'] ?: 3))),
            'length'          => max(1, (int) ceil((float) ($p['comprimento_cm'] ?: 33))),
            'weight'          => max(0.05, ((int) ($p['peso_g'] ?: 400)) / 1000),
            'insurance_value' => round($i['preco'], 2),
            'quantity'        => (int) $i['qtd'],
        ];
    }

    $host = $c['me_sandbox'] ? 'https://sandbox.melhorenvio.com.br' : 'https://melhorenvio.com.br';
    $ch = curl_init($host . '/api/v2/me/shipment/calculate');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $c['me_token'],
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: Malucas Discos (' . ($c['mail_loja'] ?: 'contato@malucasdiscos.com.br') . ')',
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'from'     => ['postal_code' => $c['cep_origem']],
            'to'       => ['postal_code' => $cepDestino],
            'products' => $produtos,
            'options'  => ['receipt' => false, 'own_hand' => false],
            // 1=PAC, 2=SEDEX, 17=Mini Envios (Correios); ajuste no painel se quiser Jadlog etc.
            'services' => '1,2,17',
        ]),
    ]);
    $res = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($res === false || $code >= 400) {
        error_log("MelhorEnvio calculate -> HTTP $code: " . (string) $res);
        return $c['frete_fixo'] > 0
            ? [['servico' => 'Correios (valor fixo)', 'empresa' => 'Correios', 'preco' => $c['frete_fixo'], 'prazo' => 7]]
            : [];
    }

    $opcoes = [];
    foreach (json_decode((string) $res, true) ?: [] as $s) {
        if (!empty($s['error']) || !isset($s['price'])) {
            continue;
        }
        $opcoes[] = [
            'servico' => (string) ($s['name'] ?? 'Correios'),
            'empresa' => (string) ($s['company']['name'] ?? 'Correios'),
            'preco'   => (float) ($s['custom_price'] ?? $s['price']),
            'prazo'   => (int) ($s['custom_delivery_time'] ?? $s['delivery_time'] ?? 0),
        ];
    }
    usort($opcoes, fn ($a, $b) => $a['preco'] <=> $b['preco']);
    return $opcoes;
}
