<?php
require __DIR__ . '/../../app/bootstrap.php';

if (admin_atual()) {
    redirect('/admin/');
}
$erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!rate_limit('admin-login', 5, 900)) {
        $erro = 'Muitas tentativas. Aguarde 15 minutos.';
    } elseif (admin_login((string) ($_POST['email'] ?? ''), (string) ($_POST['senha'] ?? ''))) {
        redirect('/admin/');
    } else {
        $erro = 'E-mail ou senha incorretos.';
    }
}
$tituloPagina = 'Entrar';
$admin = ['nome' => ''];
require __DIR__ . '/../../app/views/admin-header.php';
?>
<h1>Admin — entrar</h1>
<?php if ($erro): ?><div class="flash flash-erro"><?= e($erro) ?></div><?php endif; ?>
<form method="post" class="painel" style="max-width:420px">
  <?= csrf_field() ?>
  <div class="campo"><label for="email">E-mail</label><input id="email" type="email" name="email" required autofocus></div>
  <div class="campo"><label for="senha">Senha</label><input id="senha" type="password" name="senha" required></div>
  <button class="btn" type="submit">Entrar</button>
</form>
</main>
</body>
</html>
