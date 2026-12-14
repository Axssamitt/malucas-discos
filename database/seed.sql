-- Malucas Discos — dados iniciais: 23 gêneros + discos de EXEMPLO
-- (troque pelos discos reais no painel admin; apague os exemplos quando quiser)
SET NAMES utf8mb4;

INSERT IGNORE INTO generos (nome, slug, ordem) VALUES
('Metal','metal',1),('Hard Rock','hard-rock',2),('Progressivo','progressivo',3),
('Punk','punk',4),('Hard Core','hard-core',5),('Country','country',6),
('Folk','folk',7),('Bluegrass','bluegrass',8),('MPB','mpb',9),
('Rock Nacional','rock-nacional',10),('Rock Internacional','rock-internacional',11),
('Blues','blues',12),('Soul','soul',13),('Hip Hop','hip-hop',14),
('Rap Nacional','rap-nacional',15),('Ska','ska',16),('Funk 70''s','funk-70s',17),
('Alternativo','alternativo',18),('Grunge','grunge',19),('Garage','garage',20),
('Surf Music','surf-music',21),('Pop Atual','pop-atual',22),
('Lançamentos Selos Nacionais','lancamentos-selos-nacionais',23);

INSERT IGNORE INTO produtos
  (slug, titulo, artista, ano, selo, condicao, descricao, tracklist, preco, preco_promocional, estoque, destaque)
VALUES
('os-mutantes-os-mutantes', 'Os Mutantes', 'Os Mutantes', 1968, 'Polydor',
 'Usado — capa VG+, mídia VG+',
 'Estreia psicodélica dos Mutantes. Prensagem nacional de época, som limpo e encarte original.',
 'A1 Panis et Circenses
A2 A Minha Menina
A3 O Relógio
B1 Baby
B2 Senhor F',
 349.90, NULL, 1, 1),
('tim-maia-tim-maia-1970', 'Tim Maia', 'Tim Maia', 1970, 'Polydor',
 'Usado — capa VG, mídia NM',
 'O primeiro disco do síndico: soul brasileiro em estado de graça.',
 'A1 Azul da Cor do Mar
A2 Cristina
B1 Padre Cícero
B2 Risos',
 289.90, 249.90, 2, 1),
('black-sabbath-paranoid', 'Paranoid', 'Black Sabbath', 1970, 'Vertigo',
 'Usado — capa VG+, mídia VG+',
 'O disco que definiu o heavy metal. Edição importada, gatefold.',
 'A1 War Pigs
A2 Paranoid
A3 Planet Caravan
B1 Iron Man
B2 Electric Funeral',
 419.90, NULL, 1, 1),
('racionais-mcs-sobrevivendo-no-inferno', 'Sobrevivendo no Inferno', 'Racionais MCs', 1997, 'Cosa Nostra',
 'Novo — lacrado',
 'Reedição em vinil duplo do maior disco do rap nacional.',
 'A1 Jorge da Capadócia
A2 Gênesis
B1 Capítulo 4, Versículo 3
C1 Diário de um Detento',
 229.90, NULL, 5, 1),
('miles-davis-kind-of-blue', 'Kind of Blue', 'Miles Davis', 1959, 'Columbia',
 'Novo — lacrado, 180g',
 'O álbum de jazz mais vendido da história, remasterizado em 180 gramas.',
 'A1 So What
A2 Freddie Freeloader
B1 Blue in Green
B2 All Blues',
 259.90, NULL, 3, 0),
('legiao-urbana-dois', 'Dois', 'Legião Urbana', 1986, 'EMI',
 'Usado — capa VG, mídia VG+',
 'Tempo Perdido, Eduardo e Mônica e Índios no mesmo disco. Prensagem nacional.',
 'A1 Daniel na Cova dos Leões
A2 Quase Sem Querer
B1 Eduardo e Mônica
B2 Tempo Perdido',
 179.90, NULL, 4, 0);

-- Liga os exemplos aos gêneros
INSERT IGNORE INTO produto_generos (produto_id, genero_id)
SELECT p.id, g.id FROM produtos p, generos g
WHERE (p.slug = 'os-mutantes-os-mutantes' AND g.slug IN ('mpb','rock-nacional'))
   OR (p.slug = 'tim-maia-tim-maia-1970' AND g.slug IN ('soul','mpb',"funk-70s"))
   OR (p.slug = 'black-sabbath-paranoid' AND g.slug IN ('metal','hard-rock'))
   OR (p.slug = 'racionais-mcs-sobrevivendo-no-inferno' AND g.slug IN ('rap-nacional','hip-hop'))
   OR (p.slug = 'miles-davis-kind-of-blue' AND g.slug IN ('blues'))
   OR (p.slug = 'legiao-urbana-dois' AND g.slug IN ('rock-nacional'));

INSERT IGNORE INTO configuracoes (chave, valor) VALUES
('loja_nome', 'Malucas Discos'),
('loja_cidade', 'Londrina/PR'),
('aviso_home', '');
