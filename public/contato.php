<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/mailer.php';

$erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!rate_limit('contato', 5, 600)) {
        $erro = 'Muitas mensagens. Aguarde alguns minutos.';
    } else {
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $mensagem = trim((string) ($_POST['mensagem'] ?? ''));
        if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $mensagem === '') {
            $erro = 'Preencha nome, e-mail válido e mensagem.';
        } else {
            $loja = md_config()['mail_loja'];
            if ($loja !== '') {
                enviar_email($loja, 'Contato pelo site — ' . $nome,
                    '<p><strong>' . e($nome) . '</strong> (' . e($email) . ')</p><p>' . nl2br(e($mensagem)) . '</p>');
            }
            flash('Mensagem enviada! Respondemos em breve. 🎸');
            redirect('/contato.php');
        }
    }
}
$c = md_config();
$tituloPagina = 'Contato';
require __DIR__ . '/../app/views/header.php';
?>
<h1>Contato</h1>
<?php if ($erro): ?><div class="flash flash-erro"><?= e($erro) ?></div><?php endif; ?>
<p>Procurando um disco específico ou com dúvida sobre um pedido? Fala com a gente:</p>
<ul>
  <?php if ($c['whatsapp']): ?><li>WhatsApp: <a href="https://wa.me/<?= e($c['whatsapp']) ?>" rel="noopener">chamar agora</a></li><?php endif; ?>
  <?php if ($c['instagram']): ?><li>Instagram: <a href="<?= e($c['instagram']) ?>" rel="noopener">@malucasdiscos</a></li><?php endif; ?>
  <?php if ($c['mail_loja']): ?><li>E-mail: <a href="mailto:<?= e($c['mail_loja']) ?>"><?= e($c['mail_loja']) ?></a></li><?php endif; ?>
</ul>
<form method="post" class="painel">
  <?= csrf_field() ?>
  <div class="campo"><label for="nome">Nome</label><input id="nome" name="nome" required value="<?= old('nome') ?>"></div>
  <div class="campo"><label for="email">E-mail</label><input id="email" type="email" name="email" required value="<?= old('email') ?>"></div>
  <div class="campo"><label for="mensagem">Mensagem</label><textarea id="mensagem" name="mensagem" rows="5" required><?= old('mensagem') ?></textarea></div>
  <button class="btn" type="submit">Enviar</button>
</form>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
