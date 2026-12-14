# Malucas Discos Grooves 💿

E-commerce de discos de vinil em **PHP 8 + MySQL**, feito para hospedagem
compartilhada na **HostGator** (mesmo modelo do juliospizzahouse.com.br).
Substitui a vitrine Lovable + Shopify: sem mensalidade de plataforma, você
atualiza tudo pelo painel admin.

**Os discos mais malucos do Brasil!** 🇧🇷

## O que tem

- **Loja**: home com os 23 gêneros e destaques, catálogo com busca, filtro por
  gênero, ordenação e paginação, página do disco (artista, ano, selo, condição,
  tracklist, fotos), carrinho, checkout, conta do cliente com histórico de pedidos.
- **Painel admin** (`/admin/`): CRUD de produtos (foto, preço, promoção, estoque,
  destaque na home, gêneros, peso/medidas p/ frete), gêneros, pedidos (status +
  código de rastreio, com e-mail automático ao enviar), configurações e status
  das integrações. Login com `password_hash` + sessão httpOnly.
- **Pagamento — Mercado Pago Checkout Pro** (grátis, taxa só por venda):
  Pix, cartão e boleto. Webhook confirma o pagamento, baixa o estoque uma única
  vez e avisa cliente e loja por e-mail.
- **Frete — Melhor Envio** (conta gratuita): cotação em tempo real dos Correios
  (PAC, SEDEX, Mini Envios) no carrinho e no checkout, sem contrato com os
  Correios; a etiqueta é comprada no painel do Melhor Envio com desconto.
  Fallback de frete fixo se o token não estiver configurado.
- **E-mail — Resend** (grátis até 3.000/mês): pedido recebido, pagamento
  confirmado, pedido enviado com rastreio, contato do site.
- **Segurança**: PDO com prepared statements em tudo, CSRF nos formulários,
  rate-limit em login/checkout/contato/frete, upload validado (tipo real,
  5 MB, nome aleatório, pasta sem execução de PHP), headers de segurança,
  HTTPS forçado, segredos só no `.env` fora do `public_html`, SEO pt-BR
  (title/meta/OG por produto), menu mobile, preços em R$ formatados.

## Estrutura

```
app/            código fora da web (config, banco, integrações, views)
public/         → vai para o public_html (páginas, assets, admin/, uploads/)
database/       schema.sql + seed.sql (23 gêneros + discos de exemplo)
tools/          criar-admin.php, dev-setup.php (teste local com SQLite)
.devcontainer/  Codespace com PHP 8.3 + MySQL 8
.env.example    modelo das configurações (copie para .env fora do public_html)
```

## Rodar no Codespace / local

1. Abra o repositório no GitHub Codespaces (o `.devcontainer` sobe PHP + MySQL).
2. No terminal do codespace:
   ```bash
   cp .env.example .env   # ajuste DB_* para db/malucas/malucas/malucas
   mysql -h db -u malucas -pmalucas malucas < database/schema.sql
   mysql -h db -u malucas -pmalucas malucas < database/seed.sql
   php tools/criar-admin.php "Seu Nome" seu@email.com
   php -S localhost:8080 -t public
   ```
3. Sem MySQL por perto? Teste rápido com SQLite:
   ```bash
   php tools/dev-setup.php
   DB_DRIVER=sqlite DB_PATH=$PWD/tools/dev.db APP_ENV=development \
     APP_URL=http://localhost:8080 php -S localhost:8080 -t public
   # admin de teste: admin@malucas.local / malucas12345 (só local!)
   ```

## Deploy na HostGator (passo a passo)

1. **Banco**: cPanel → *Bancos de dados MySQL* → crie um banco (ex.: `usuario_malucas`)
   e um usuário com senha forte; associe o usuário ao banco com **todos os privilégios**.
2. **Tabelas**: cPanel → *phpMyAdmin* → selecione o banco → aba *Importar* →
   importe `database/schema.sql` e depois `database/seed.sql`.
3. **Arquivos** (Gerenciador de Arquivos ou FTP):
   - conteúdo de `public/` → dentro de `public_html/`
   - pasta `app/` → na pasta **home** (acima do `public_html`), ou seja, `~/app`
   - crie `public_html/uploads/` com permissão **755**
4. **Configuração**: copie `.env.example` para `~/.env` (na home, **fora** do
   `public_html`), preencha banco, `APP_URL` com seu domínio e as chaves abaixo.
   Confira que `https://SEU-DOMINIO/.env` retorna 403/404.
5. **SSL**: cPanel → *SSL/TLS* → ative o certificado gratuito (Let's Encrypt).
   O `.htaccess` já força HTTPS.
6. **Admin**: via SSH/terminal do cPanel, na home:
   `php tools/criar-admin.php "Seu Nome" seu@email.com`
   (suba a pasta `tools/` só para isso e apague depois, ou crie o hash no
   phpMyAdmin). Acesse `https://SEU-DOMINIO/admin/`.
7. Apague os discos de exemplo no admin e cadastre os reais. 🎸

## Chaves das integrações (todas gratuitas)

| Serviço | Onde pegar | Variável no `.env` |
|---|---|---|
| Mercado Pago | mercadopago.com.br/developers → criar aplicação → *Credenciais de produção* | `MP_ACCESS_TOKEN`, `MP_PUBLIC_KEY` |
| Webhook MP | mesma aplicação → *Webhooks* → URL `https://SEU-DOMINIO/webhook-mercadopago.php`, evento **Pagamentos** | `MP_WEBHOOK_SECRET` |
| Melhor Envio | melhorenvio.com.br → *Integrações → Permissões de acesso → Gerar token* (permissão `shipping-calculate`; vale 30 dias, renove) | `MELHOR_ENVIO_TOKEN`, `CEP_ORIGEM` |
| Resend | resend.com → *API Keys* | `RESEND_API_KEY`, `MAIL_FROM`, `MAIL_LOJA` |

Sem as chaves, a loja funciona em modo degradado: pedido é criado e a loja
combina pagamento/frete manualmente; e-mails vão só para o log. O painel
`/admin/configuracoes.php` mostra o que falta.

> Dica Resend: para enviar do seu domínio (em vez de `onboarding@resend.dev`),
> verifique o domínio no painel do Resend e ajuste `MAIL_FROM`.

## Atualizar a loja no dia a dia

Tudo pelo `/admin/`: novo disco em **+ Novo disco** (foto, preço, estoque,
gêneros, destaque), pedidos em **Pedidos** (ao postar nos Correios/Melhor
Envio, marque *enviado* e cole o rastreio — o cliente recebe e-mail).
Nenhuma alteração de código é necessária para operar a loja.

## Observações

- O estoque baixa quando o Mercado Pago confirma o pagamento (webhook),
  não na criação do pedido — acompanhe pedidos `aguardando_pagamento` antigos
  e cancele no admin se o cliente sumir.
- Peso/medidas padrão do LP embalado: 400 g, 33×33×3 cm (editável por produto).
- PHP 8.0+ com extensões `pdo_mysql`, `curl`, `mbstring` (padrão na HostGator).
