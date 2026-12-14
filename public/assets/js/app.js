// Menu mobile
const btn = document.getElementById('menuBtn');
const menu = document.getElementById('menu');
if (btn && menu) {
  btn.addEventListener('click', () => {
    const aberto = menu.classList.toggle('aberto');
    btn.setAttribute('aria-expanded', aberto ? 'true' : 'false');
  });
}

// Galeria do produto: trocar imagem principal ao clicar na miniatura
document.querySelectorAll('.miniaturas img').forEach((img) => {
  img.addEventListener('click', () => {
    const principal = document.getElementById('fotoPrincipal');
    if (principal) principal.src = img.src;
  });
});

// Cotação de frete no carrinho/checkout (AJAX para /api-frete.php)
const formFrete = document.getElementById('formFrete');
if (formFrete) {
  formFrete.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const cep = document.getElementById('cepFrete').value.replace(/\D/g, '');
    const caixa = document.getElementById('resultadoFrete');
    if (cep.length !== 8) { caixa.innerHTML = '<p>Digite um CEP válido com 8 dígitos.</p>'; return; }
    caixa.innerHTML = '<p>Calculando…</p>';
    try {
      const r = await fetch('/api-frete.php?cep=' + cep);
      const dados = await r.json();
      if (!dados.opcoes || !dados.opcoes.length) {
        caixa.innerHTML = '<p>Não foi possível cotar para esse CEP agora. O frete será confirmado no checkout.</p>';
        return;
      }
      caixa.innerHTML = dados.opcoes.map((o, i) =>
        '<label style="display:block;margin:8px 0"><input type="radio" name="frete_opcao" value="' + i + '"' +
        (i === 0 ? ' checked' : '') + '> ' + o.empresa + ' ' + o.servico + ' — <strong>' +
        o.preco.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }) + '</strong>' +
        (o.prazo ? ' (' + o.prazo + ' dias úteis)' : '') + '</label>'
      ).join('');
      const campoCep = document.getElementById('cep');
      if (campoCep && !campoCep.value) campoCep.value = cep;
    } catch (e) {
      caixa.innerHTML = '<p>Erro ao cotar o frete. Tente novamente.</p>';
    }
  });
}

// Máscara simples de CEP
document.querySelectorAll('input[data-mask="cep"]').forEach((el) => {
  el.addEventListener('input', () => {
    const v = el.value.replace(/\D/g, '').slice(0, 8);
    el.value = v.length > 5 ? v.slice(0, 5) + '-' + v.slice(5) : v;
  });
});
