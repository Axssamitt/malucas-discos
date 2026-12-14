<?php
declare(strict_types=1);

/** Carrinho na sessão: [produto_id => quantidade]. Preço/estoque sempre do banco. */

function cart_items_raw(): array
{
    md_session_start();
    return $_SESSION['carrinho'] ?? [];
}

function cart_add(int $produtoId, int $qtd = 1): void
{
    md_session_start();
    $atual = (int) ($_SESSION['carrinho'][$produtoId] ?? 0);
    $_SESSION['carrinho'][$produtoId] = max(1, min(99, $atual + $qtd));
}

function cart_set(int $produtoId, int $qtd): void
{
    md_session_start();
    if ($qtd <= 0) {
        unset($_SESSION['carrinho'][$produtoId]);
    } else {
        $_SESSION['carrinho'][$produtoId] = min(99, $qtd);
    }
}

function cart_clear(): void
{
    md_session_start();
    unset($_SESSION['carrinho']);
}

function cart_count(): int
{
    return array_sum(cart_items_raw());
}

/**
 * Itens do carrinho com dados atuais do banco.
 * Remove silenciosamente produtos inativos/excluídos e limita ao estoque.
 * @return array{itens: array, subtotal: float}
 */
function cart_detalhado(): array
{
    $raw = cart_items_raw();
    if (!$raw) {
        return ['itens' => [], 'subtotal' => 0.0];
    }
    $ids = array_map('intval', array_keys($raw));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $produtos = db_all(
        "SELECT p.id, p.slug, p.titulo, p.artista, p.preco, p.preco_promocional, p.estoque,
                p.peso_g, p.largura_cm, p.altura_cm, p.comprimento_cm,
                (SELECT arquivo FROM produto_imagens WHERE produto_id = p.id ORDER BY ordem, id LIMIT 1) AS imagem
           FROM produtos p WHERE p.ativo = 1 AND p.id IN ($in)",
        $ids
    );
    $itens = [];
    $subtotal = 0.0;
    $vistos = [];
    foreach ($produtos as $p) {
        $id = (int) $p['id'];
        $vistos[$id] = true;
        $qtd = min((int) $raw[$id], max(0, (int) $p['estoque']));
        if ($qtd <= 0) {
            continue;
        }
        $preco = preco_final($p);
        $itens[] = ['produto' => $p, 'qtd' => $qtd, 'preco' => $preco, 'total' => $preco * $qtd];
        $subtotal += $preco * $qtd;
    }
    // Limpa da sessão o que sumiu do catálogo.
    md_session_start();
    foreach (array_keys($raw) as $id) {
        if (!isset($vistos[(int) $id])) {
            unset($_SESSION['carrinho'][$id]);
        }
    }
    return ['itens' => $itens, 'subtotal' => $subtotal];
}
