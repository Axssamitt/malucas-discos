<?php
declare(strict_types=1);

/**
 * E-mail transacional via Resend (plano gratuito: 3.000/mês).
 * Sem RESEND_API_KEY, apenas registra no log — nunca quebra o fluxo da loja.
 */

function enviar_email(string $para, string $assunto, string $html): bool
{
    $c = md_config();
    if ($c['resend_key'] === '' || $para === '') {
        error_log("E-mail (sem Resend configurado) para $para: $assunto");
        return false;
    }
    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $c['resend_key'],
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'from'    => $c['mail_from'],
            'to'      => [$para],
            'subject' => $assunto,
            'html'    => $html,
        ]),
    ]);
    $res = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($code >= 400) {
        error_log("Resend -> HTTP $code: " . (string) $res);
        return false;
    }
    return true;
}

function email_pedido(array $pedido, string $titulo, string $mensagem): void
{
    $html = '<div style="font-family:Arial,sans-serif;background:#0a0a0a;color:#f5f5f5;padding:24px">'
        . '<h1 style="color:#ff2038;margin:0 0 8px">MALUCAS DISCOS</h1>'
        . '<p>' . e($mensagem) . '</p>'
        . '<p>Pedido <strong>#' . (int) $pedido['id'] . '</strong> — total <strong>'
        . brl((float) $pedido['total']) . '</strong></p>'
        . '<p style="color:#999">Os discos mais malucos do Brasil!</p></div>';
    enviar_email((string) $pedido['email'], $titulo . ' — pedido #' . (int) $pedido['id'], $html);
    $loja = md_config()['mail_loja'];
    if ($loja !== '') {
        enviar_email($loja, '[Loja] ' . $titulo . ' — pedido #' . (int) $pedido['id'], $html);
    }
}
