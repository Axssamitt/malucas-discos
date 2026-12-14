<?php
/**
 * Teste local SEM MySQL: cria um SQLite com o mesmo schema/seed e um admin de teste.
 * Uso:
 *   php tools/dev-setup.php
 *   DB_DRIVER=sqlite DB_PATH=$PWD/tools/dev.db APP_ENV=development APP_URL=http://localhost:8080 \
 *     php -S localhost:8080 -t public
 * Admin de teste: admin@malucas.local / malucas12345  (SÓ local — nunca em produção)
 */
if (PHP_SAPI !== 'cli') {
    exit('Somente via terminal.');
}
$path = __DIR__ . '/dev.db';
@unlink($path);
$pdo = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$pdo->exec("
CREATE TABLE generos (id INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT NOT NULL UNIQUE, slug TEXT NOT NULL UNIQUE, ordem INT NOT NULL DEFAULT 0, ativo INT NOT NULL DEFAULT 1);
CREATE TABLE produtos (id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT NOT NULL UNIQUE, titulo TEXT NOT NULL, artista TEXT NOT NULL,
  ano INT, selo TEXT, condicao TEXT, formato TEXT DEFAULT 'LP 12\"', descricao TEXT, tracklist TEXT,
  preco REAL NOT NULL, preco_promocional REAL, estoque INT NOT NULL DEFAULT 0, destaque INT NOT NULL DEFAULT 0,
  ativo INT NOT NULL DEFAULT 1, peso_g INT NOT NULL DEFAULT 400, largura_cm REAL NOT NULL DEFAULT 33,
  altura_cm REAL NOT NULL DEFAULT 3, comprimento_cm REAL NOT NULL DEFAULT 33,
  criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, atualizado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE produto_imagens (id INTEGER PRIMARY KEY AUTOINCREMENT, produto_id INT NOT NULL REFERENCES produtos(id) ON DELETE CASCADE, arquivo TEXT NOT NULL, ordem INT NOT NULL DEFAULT 0);
CREATE TABLE produto_generos (produto_id INT NOT NULL REFERENCES produtos(id) ON DELETE CASCADE, genero_id INT NOT NULL REFERENCES generos(id) ON DELETE CASCADE, PRIMARY KEY (produto_id, genero_id));
CREATE TABLE clientes (id INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT NOT NULL, email TEXT NOT NULL UNIQUE, senha_hash TEXT NOT NULL,
  telefone TEXT, cpf TEXT, cep TEXT, endereco TEXT, numero TEXT, complemento TEXT, bairro TEXT, cidade TEXT, uf TEXT,
  criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE pedidos (id INTEGER PRIMARY KEY AUTOINCREMENT, cliente_id INT REFERENCES clientes(id) ON DELETE SET NULL,
  nome TEXT NOT NULL, email TEXT NOT NULL, telefone TEXT, cpf TEXT, cep TEXT NOT NULL, endereco TEXT NOT NULL,
  numero TEXT NOT NULL, complemento TEXT, bairro TEXT, cidade TEXT NOT NULL, uf TEXT NOT NULL,
  subtotal REAL NOT NULL, frete REAL NOT NULL DEFAULT 0, frete_servico TEXT, total REAL NOT NULL,
  status TEXT NOT NULL DEFAULT 'aguardando_pagamento', pagamento_status TEXT NOT NULL DEFAULT 'pendente',
  mp_preference_id TEXT, mp_payment_id TEXT, codigo_rastreio TEXT,
  criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, atualizado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE pedido_itens (id INTEGER PRIMARY KEY AUTOINCREMENT, pedido_id INT NOT NULL REFERENCES pedidos(id) ON DELETE CASCADE,
  produto_id INT REFERENCES produtos(id) ON DELETE SET NULL, titulo TEXT NOT NULL, artista TEXT NOT NULL,
  preco_unitario REAL NOT NULL, quantidade INT NOT NULL DEFAULT 1);
CREATE TABLE admins (id INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
  senha_hash TEXT NOT NULL, ultimo_login TEXT, criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE configuracoes (chave TEXT PRIMARY KEY, valor TEXT);
");

// Seed: reaproveita database/seed.sql traduzindo o mínimo (INSERT IGNORE -> INSERT OR IGNORE)
$seed = file_get_contents(__DIR__ . '/../database/seed.sql');
$seed = str_replace(['INSERT IGNORE INTO', 'SET NAMES utf8mb4;'], ['INSERT OR IGNORE INTO', ''], $seed);
$pdo->exec($seed);

$pdo->prepare('INSERT INTO admins (nome, email, senha_hash) VALUES (?, ?, ?)')
    ->execute(['Admin Teste', 'admin@malucas.local', password_hash('malucas12345', PASSWORD_DEFAULT)]);

echo "Banco de teste criado em tools/dev.db\n";
echo "Admin de teste: admin@malucas.local / malucas12345\n";
echo "Suba o site: DB_DRIVER=sqlite DB_PATH=\$PWD/tools/dev.db APP_ENV=development APP_URL=http://localhost:8080 php -S localhost:8080 -t public\n";
