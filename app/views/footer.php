<?php $c = md_config(); ?>
</main>
<footer class="rodape">
  <div class="container rodape-grid">
    <div>
      <p class="logo">MALUCAS<span>DISCOS</span></p>
      <p>Vinil com atitude. Os discos mais malucos do Brasil! 🇧🇷</p>
      <p>Pagamento via Pix, cartão ou boleto (Mercado Pago). Envio pelos Correios para todo o Brasil.</p>
    </div>
    <nav>
      <h3>Loja</h3>
      <a href="/catalogo.php">Catálogo</a>
      <a href="/conta.php">Minha conta</a>
      <a href="/carrinho.php">Carrinho</a>
    </nav>
    <nav>
      <h3>Ajuda</h3>
      <a href="/contato.php">Contato</a>
      <a href="/trocas.php">Trocas e devoluções</a>
      <a href="/privacidade.php">Privacidade</a>
    </nav>
    <div>
      <h3>Fale com a gente</h3>
      <?php if ($c['whatsapp']): ?><p><a href="https://wa.me/<?= e($c['whatsapp']) ?>" rel="noopener">WhatsApp</a></p><?php endif; ?>
      <?php if ($c['instagram']): ?><p><a href="<?= e($c['instagram']) ?>" rel="noopener">Instagram</a></p><?php endif; ?>
      <?php if ($c['mail_loja']): ?><p><a href="mailto:<?= e($c['mail_loja']) ?>"><?= e($c['mail_loja']) ?></a></p><?php endif; ?>
    </div>
  </div>
  <p class="copy">© <?= date('Y') ?> Malucas Discos</p>
</footer>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
