CREATE DATABASE empreende_comunidade;
USE empreende_comunidade;

CREATE TABLE usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL,
  perfil ENUM('admin','mentor','participante') NOT NULL DEFAULT 'admin',
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE participantes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NULL,
  nome VARCHAR(120) NOT NULL,
  telefone VARCHAR(20) NULL,
  email VARCHAR(150) NULL,
  bairro VARCHAR(100) NULL,
  situacao ENUM('ativo','concluido','desligado') NOT NULL DEFAULT 'ativo',
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_part_nome (nome),
  INDEX idx_part_situacao (situacao),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE inscricoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  participante_id INT UNSIGNED NULL,
  nome VARCHAR(120) NOT NULL,
  telefone VARCHAR(20) NOT NULL,
  email VARCHAR(150) NOT NULL,
  bairro VARCHAR(100) NOT NULL,
  possui_negocio TINYINT(1) NOT NULL,
  nome_negocio VARCHAR(120) NULL,
  habilidade VARCHAR(255) NOT NULL,
  produtos_servicos TEXT NULL,
  ideia_negocio TEXT NULL,
  dificuldades VARCHAR(255) NULL,
  expectativas TEXT NULL,
  consentimento_lgpd TINYINT(1) NOT NULL,
  status ENUM('recebida','em_analise','aprovada','nao_selecionada') NOT NULL DEFAULT 'recebida',
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_insc_status (status),
  INDEX idx_insc_nome (nome),
  FOREIGN KEY (participante_id) REFERENCES participantes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE negocios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  participante_id INT UNSIGNED NULL,
  nome VARCHAR(120) NOT NULL,
  categoria VARCHAR(40) NOT NULL,
  descricao_curta VARCHAR(255) NOT NULL,
  descricao TEXT NULL,
  regiao VARCHAR(120) NULL,
  imagem VARCHAR(80) NULL,
  whatsapp VARCHAR(20) NULL,
  whatsapp_autorizado TINYINT(1) NOT NULL DEFAULT 0,
  publicacao ENUM('pendente','aprovado','oculto') NOT NULL DEFAULT 'pendente',
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_neg_publicacao (publicacao),
  INDEX idx_neg_categoria (categoria),
  FOREIGN KEY (participante_id) REFERENCES participantes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE eventos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  descricao TEXT NULL,
  data_evento DATE NOT NULL,
  horario TIME NULL,
  local VARCHAR(150) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  INDEX idx_evt_data (data_evento)
) ENGINE=InnoDB;

CREATE TABLE capacitacoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(150) NOT NULL,
  data_realizacao DATE NULL,
  realizada TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

USE empreende_comunidade;

INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES
('Administrador', 'admin@empreende.com', 'Admin@2026', 'admin'),
('Cliente Teste', 'cliente@empreende.com', 'Cliente@2026', 'participante')
ON DUPLICATE KEY UPDATE
  nome = VALUES(nome),
  senha_hash = VALUES(senha_hash),
  perfil = VALUES(perfil),
  ativo = 1;

INSERT INTO participantes (usuario_id, nome, telefone, email, bairro, situacao)
SELECT u.id, u.nome, '11999990000', u.email, 'Centro', 'ativo'
FROM usuarios u
WHERE u.email = 'cliente@empreende.com'
  AND NOT EXISTS (SELECT 1 FROM participantes p WHERE p.usuario_id = u.id);