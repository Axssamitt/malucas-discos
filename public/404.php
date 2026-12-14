<?php
require __DIR__ . '/../app/bootstrap.php';
http_response_code(404);
$tituloPagina = 'Página não encontrada';
require __DIR__ . '/../app/views/header.php';
?>
<div class="vazio">
  <h1>404 — esse disco riscou</h1>
  <p>A página que você procura não existe ou saiu de catálogo.</p>
  <p><a class="btn" href="/">Voltar ao início</a></p>
</div>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
