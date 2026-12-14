<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/frete.php';

header('Content-Type: application/json; charset=utf-8');

if (!rate_limit('frete', 30, 60)) {
    http_response_code(429);
    echo json_encode(['erro' => 'Muitas cotações. Aguarde um minuto.']);
    exit;
}

$cep = preg_replace('/\D/', '', (string) ($_GET['cep'] ?? ''));
['itens' => $itens] = cart_detalhado();
if (strlen($cep) !== 8 || !$itens) {
    echo json_encode(['opcoes' => []]);
    exit;
}
echo json_encode(['opcoes' => frete_cotar($cep, $itens)]);
