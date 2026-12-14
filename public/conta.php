<?php
require __DIR__ . '/../app/bootstrap.php';

$cliente = cliente_atual();
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acao = (string) ($_POST['acao'] ?? '');

    if ($acao === 'sair') {
        cliente_logout();
        redirect('/');
    }
    if (!rate_limit('conta', 10, 600)) {
        $erro = 'Muitas tentativas. Aguarde alguns minutos.';
    } elseif ($acao === 'entrar') {
        if (cliente_login((string) ($_POST['email'] ?? ''), (string) ($_POST['senha'] ?? ''))) {
            redirect('/conta.php');
        }
        $erro = 'E-mail ou senha incorretos.';
    } elseif ($acao === 'cadastrar') {
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $senha = (string) ($_POST['senha'] ?? '');
        if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 8) {
            $erro = 'Preencha nome, e-mail válido e senha com pelo menos 8 caracteres.';
        } elseif (db_one('SELECT id FROM clientes WHERE email = ?', [$email])) {
            $erro = 'Já existe uma conta com esse e-mail. Faça login.';
        } else {
            db_exec('INSERT INTO clientes (nome, email, senha_hash) VALUES (?, ?, ?)',
                [$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
            cliente_login($email, $senha);
            flash('Conta criada! Bem-vindo(a) à Malucas Discos 🎸');
            redirect('/conta.php');
        }
    } elseif ($acao === 'atualizar' && $cliente) {
        db_exec(
            'UPDATE clientes SET nome = ?, telefone = ?, cpf = ?, cep = ?, endereco = ?, numero = ?,
                    complemento = ?, bairro = ?, cidade = ?, uf = ? WHERE id = ?',
            [
                trim((string) $_POST['nome']), trim((string) $_POST['telefone']),
                preg_replace('/\D/', '', (string) $_POST['cpf']) ?: null,
                preg_replace('/\D/', '', (string) $_POST['cep']) ?: null,
                trim((string) $_POST['endereco']), trim((string) $_POST['numero']),
                trim((string) $_POST['complemento']) ?: null, trim((string) $_POST['bairro']),
                trim((string) $_POST['cidade']), strtoupper(trim((string) $_POST['uf'])),
                $cliente['id'],
            ]
        );
        flash('Dados atualizados.');
        redirect('/conta.php');
    }
    $cliente = cliente_atual();
}

$tituloPagina = 'Minha conta';
require __DIR__ . '/../app/views/header.php';
?>
<h1>Minha conta</h1>
<?php if ($erro): ?><div class="flash flash-erro"><?= e($erro) ?></div><?php endif; ?>

<?php if (!$cliente): ?>
  <div class="form-grid">
    <div class="painel">
      <h2 style="margin-top:0">Entrar</h2>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="acao" value="entrar">
        <div class="campo"><label for="emailLogin">E-mail</label><input id="emailLogin" type="email" name="email" required></div>
        <div class="campo"><label for="senhaLogin">Senha</label><input id="senhaLogin" type="password" name="senha" required></div>
        <button class="btn" type="submit">Entrar</button>
      </form>
    </div>
    <div class="painel">
      <h2 style="margin-top:0">Criar conta</h2>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="acao" value="cadastrar">
        <div class="campo"><label for="nomeCad">Nome</label><input id="nomeCad" name="nome" required></div>
        <div class="campo"><label for="emailCad">E-mail</label><input id="emailCad" type="email" name="email" required></div>
        <div class="campo"><label for="senhaCad">Senha (mín. 8 caracteres)</label><input id="senhaCad" type="password" name="senha" required minlength="8"></div>
        <button class="btn" type="submit">Cadastrar</button>
      </form>
    </div>
  </div>
<?php else: ?>
  <p>Olá, <strong><?= e($cliente['nome']) ?></strong> (<?= e($cliente['email']) ?>)</p>
  <form method="post" style="margin-bottom:20px">
    <?= csrf_field() ?><input type="hidden" name="acao" value="sair">
    <button class="btn btn-ghost" type="submit">Sair</button>
  </form>

  <h2>Meus pedidos</h2>
  <?php $pedidos = db_all(
      'SELECT id, total, status, pagamento_status, codigo_rastreio, criado_em FROM pedidos
        WHERE cliente_id = ? ORDER BY id DESC', [$cliente['id']]); ?>
  <?php if ($pedidos): ?>
    <table>
      <thead><tr><th>Pedido</th><th>Data</th><th>Total</th><th>Status</th><th>Rastreio</th></tr></thead>
      <tbody>
      <?php foreach ($pedidos as $pd): ?>
        <tr>
          <td><a href="/pedido.php?id=<?= (int) $pd['id'] ?>">#<?= (int) $pd['id'] ?></a></td>
          <td><?= e(date('d/m/Y', strtotime($pd['criado_em']))) ?></td>
          <td><?= brl((float) $pd['total']) ?></td>
          <td><?= e(str_replace('_', ' ', $pd['status'])) ?> (<?= e($pd['pagamento_status']) ?>)</td>
          <td><?= e($pd['codigo_rastreio'] ?: '—') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p>Você ainda não fez pedidos. <a href="/catalogo.php">Ver o catálogo</a></p>
  <?php endif; ?>

  <h2>Meus dados de entrega</h2>
  <form method="post" class="painel">
    <?= csrf_field() ?><input type="hidden" name="acao" value="atualizar">
    <div class="form-grid">
      <div class="campo"><label>Nome</label><input name="nome" value="<?= e($cliente['nome']) ?>" required></div>
      <div class="campo"><label>Telefone/WhatsApp</label><input name="telefone" value="<?= e($cliente['telefone'] ?? '') ?>"></div>
      <div class="campo"><label>CPF</label><input name="cpf" value="<?= e($cliente['cpf'] ?? '') ?>"></div>
      <div class="campo"><label>CEP</label><input name="cep" data-mask="cep" value="<?= e($cliente['cep'] ?? '') ?>"></div>
      <div class="campo"><label>Endereço</label><input name="endereco" value="<?= e($cliente['endereco'] ?? '') ?>"></div>
      <div class="campo"><label>Número</label><input name="numero" value="<?= e($cliente['numero'] ?? '') ?>"></div>
      <div class="campo"><label>Complemento</label><input name="complemento" value="<?= e($cliente['complemento'] ?? '') ?>"></div>
      <div class="campo"><label>Bairro</label><input name="bairro" value="<?= e($cliente['bairro'] ?? '') ?>"></div>
      <div class="campo"><label>Cidade</label><input name="cidade" value="<?= e($cliente['cidade'] ?? '') ?>"></div>
      <div class="campo"><label>UF</label><input name="uf" maxlength="2" value="<?= e($cliente['uf'] ?? '') ?>"></div>
    </div>
    <button class="btn" type="submit">Salvar</button>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
