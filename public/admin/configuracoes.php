<?php
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/mercadopago.php';
$admin = admin_require();

/** Configurações editáveis sem mexer em código (tabela configuracoes). */
$campos = [
    'loja_nome'     => 'Nome da loja',
    'loja_cidade'   => 'Cidade da loja (ex.: Londrina/PR)',
    'aviso_home'    => 'Aviso na loja (texto livre)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys($campos) as $chave) {
        $valor = trim((string) ($_POST[$chave] ?? ''));
        // INSERT ... ON DUPLICATE KEY é MySQL; para portabilidade, tenta update e depois insert.
        if (db_exec('UPDATE configuracoes SET valor = ? WHERE chave = ?', [$valor, $chave]) === 0
            && !db_one('SELECT chave FROM configuracoes WHERE chave = ?', [$chave])) {
            db_exec('INSERT INTO configuracoes (chave, valor) VALUES (?, ?)', [$chave, $valor]);
        }
    }
    flash('Configurações salvas.');
    redirect('/admin/configuracoes.php');
}

$c = md_config();
$tituloPagina = 'Configurações';
require __DIR__ . '/../../app/views/admin-header.php';
?>
<h1>Configurações</h1>

<form method="post" class="painel">
  <?= csrf_field() ?>
  <?php foreach ($campos as $chave => $rotulo): ?>
    <div class="campo"><label><?= e($rotulo) ?></label>
      <input name="<?= $chave ?>" value="<?= e(md_setting($chave, '') ?? '') ?>"></div>
  <?php endforeach; ?>
  <button class="btn" type="submit">Salvar</button>
</form>

<div class="painel">
  <h2 style="margin-top:0">Integrações (configuradas no arquivo .env do servidor)</h2>
  <table>
    <tr><td>Mercado Pago (Pix/cartão/boleto)</td>
        <td><?= mp_configurado() ? '✅ ativo' : '⛔ falta MP_ACCESS_TOKEN' ?></td></tr>
    <tr><td>Webhook Mercado Pago (assinatura)</td>
        <td><?= $c['mp_webhook_secret'] !== '' ? '✅ segredo configurado' : '⚠️ sem MP_WEBHOOK_SECRET (ainda reconsulta a API)' ?></td></tr>
    <tr><td>Melhor Envio (frete Correios)</td>
        <td><?= $c['me_token'] !== '' ? '✅ ativo' . ($c['me_sandbox'] ? ' (sandbox)' : '') : '⛔ falta MELHOR_ENVIO_TOKEN' . ($c['frete_fixo'] > 0 ? ' — usando frete fixo de ' . brl($c['frete_fixo']) : '') ?></td></tr>
    <tr><td>CEP de origem</td><td><?= $c['cep_origem'] !== '' ? '✅ ' . e($c['cep_origem']) : '⛔ falta CEP_ORIGEM' ?></td></tr>
    <tr><td>Resend (e-mails)</td>
        <td><?= $c['resend_key'] !== '' ? '✅ ativo' : '⛔ falta RESEND_API_KEY (e-mails só vão para o log)' ?></td></tr>
    <tr><td>URL do site (APP_URL)</td><td><?= $c['app_url'] !== '' ? '✅ ' . e($c['app_url']) : '⛔ falta APP_URL (necessária p/ retorno e webhook do Mercado Pago)' ?></td></tr>
  </table>
  <p style="color:var(--muted)">Chaves e senhas nunca ficam no código nem neste painel: ficam no arquivo
  <code>.env</code> fora do <code>public_html</code> (veja o README do projeto).</p>
</div>
</main>
</body>
</html>
