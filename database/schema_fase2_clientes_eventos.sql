-- ============================================================
-- Fase 2 — Clientes, Eventos (serviços) e vínculo com Fornecedores
-- Sistema de Gestão de Fornecedores - Proventus Promoções
--
-- Este script é ADITIVO: pode ser rodado com segurança sobre o
-- banco que já está em produção/uso (usa CREATE TABLE IF NOT EXISTS).
-- Basta importar depois do schema.sql original.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- CLIENTES
-- ============================================================
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_pessoa ENUM('Fisica','Juridica') NOT NULL DEFAULT 'Fisica',
    nome VARCHAR(180) NOT NULL,           -- nome completo (PF) ou razão social (PJ)
    nome_fantasia VARCHAR(180) NULL,       -- apelido / nome fantasia, quando PJ
    cpf_cnpj VARCHAR(20) NULL,
    rg_ie VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    telefone VARCHAR(20) NULL,
    whatsapp VARCHAR(20) NULL,
    data_nascimento DATE NULL,
    origem VARCHAR(100) NULL,              -- como conheceu a Proventus (indicação, Instagram, Google...)
    status ENUM('Lead','Prospect','Ativo','Inativo') NOT NULL DEFAULT 'Lead',
    observacoes TEXT NULL,
    criado_por INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (criado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_cliente_status (status),
    FULLTEXT INDEX ft_cliente_busca (nome, nome_fantasia, observacoes)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cliente_enderecos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    cep VARCHAR(10) NULL,
    rua VARCHAR(180) NULL,
    numero VARCHAR(20) NULL,
    complemento VARCHAR(100) NULL,
    bairro VARCHAR(100) NULL,
    cidade VARCHAR(100) NULL,
    estado CHAR(2) NULL,
    pais VARCHAR(60) NOT NULL DEFAULT 'Brasil',
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contatos adicionais do cliente (útil quando é pessoa jurídica com vários pontos de contato)
CREATE TABLE IF NOT EXISTS cliente_contatos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    nome VARCHAR(150) NOT NULL,
    cargo VARCHAR(100) NULL,
    celular VARCHAR(20) NULL,
    whatsapp VARCHAR(20) NULL,
    email VARCHAR(150) NULL,
    observacoes TEXT NULL,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cliente_historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    tipo_alteracao VARCHAR(60) NOT NULL,
    campo VARCHAR(80) NULL,
    valor_anterior TEXT NULL,
    valor_novo TEXT NULL,
    usuario_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_cliente_hist (cliente_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- EVENTOS (o "serviço" vendido para um cliente)
-- ============================================================
CREATE TABLE IF NOT EXISTS eventos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    vendedor_id INT NULL,                  -- usuário responsável pela venda desse serviço
    nome_evento VARCHAR(180) NOT NULL,     -- ex: "Casamento Ana & Pedro", "Festa de fim de ano XPTO"
    tipo_evento VARCHAR(100) NULL,          -- casamento, aniversário, corporativo, formatura...
    descricao TEXT NULL,
    data_evento DATE NULL,
    hora_inicio TIME NULL,
    hora_fim TIME NULL,
    local_evento VARCHAR(255) NULL,
    cidade VARCHAR(100) NULL,
    estado CHAR(2) NULL,
    qtd_convidados INT NULL,
    status ENUM('Orcamento','Confirmado','Em andamento','Concluido','Cancelado') NOT NULL DEFAULT 'Orcamento',
    valor_total DECIMAL(12,2) NULL,
    valor_pago DECIMAL(12,2) NOT NULL DEFAULT 0,
    observacoes TEXT NULL,
    criado_por INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (vendedor_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    FOREIGN KEY (criado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_evento_status (status),
    INDEX idx_evento_data (data_evento),
    FULLTEXT INDEX ft_evento_busca (nome_evento, descricao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vínculo N:N entre eventos e fornecedores, com o detalhe do serviço prestado NESSE evento específico
CREATE TABLE IF NOT EXISTS evento_fornecedores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_id INT NOT NULL,
    fornecedor_id INT NOT NULL,
    servico_id INT NULL,                    -- referência opcional ao catálogo de serviços já existente
    servico_prestado VARCHAR(255) NULL,     -- descrição livre do que esse fornecedor faz NESTE evento
    valor_acordado DECIMAL(12,2) NULL,
    status ENUM('Pendente','Confirmado','Cancelado') NOT NULL DEFAULT 'Pendente',
    observacoes TEXT NULL,
    FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE,
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE CASCADE,
    FOREIGN KEY (servico_id) REFERENCES servicos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS evento_historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_id INT NOT NULL,
    tipo_alteracao VARCHAR(60) NOT NULL,
    campo VARCHAR(80) NULL,
    valor_anterior TEXT NULL,
    valor_novo TEXT NULL,
    usuario_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_evento_hist (evento_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
