-- ============================================================
-- Sistema de Gestão de Fornecedores - Proventus Promoções
-- Schema MySQL 8+ / MariaDB 10.4+
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- USUÁRIOS DO SISTEMA
-- ============================================================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    perfil ENUM('Administrador','Gerente','Financeiro','Producao','Comercial','Operacional','Visualizador') NOT NULL DEFAULT 'Visualizador',
    status ENUM('Ativo','Inativo') NOT NULL DEFAULT 'Ativo',
    ultimo_login DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tokens de sessão (autenticação via Bearer token)
CREATE TABLE IF NOT EXISTS auth_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token CHAR(64) NOT NULL UNIQUE,
    expira_em DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CATÁLOGOS (usados por múltiplos fornecedores - N:N)
-- ============================================================
CREATE TABLE IF NOT EXISTS categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS servicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tags (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS criterios_avaliacao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE,
    ordem INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- FORNECEDORES (ficha principal)
-- ============================================================
CREATE TABLE IF NOT EXISTS fornecedores (
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Dados básicos
    nome_fantasia VARCHAR(180) NOT NULL,
    razao_social VARCHAR(180) NULL,
    cpf_cnpj VARCHAR(20) NULL,
    inscricao_estadual VARCHAR(30) NULL,
    inscricao_municipal VARCHAR(30) NULL,
    status ENUM('Ativo','Inativo','Suspenso','Em negociacao','Parceiro Oficial','Fornecedor Premium') NOT NULL DEFAULT 'Em negociacao',
    favorito TINYINT(1) NOT NULL DEFAULT 0,

    -- Informações comerciais
    tempo_mercado VARCHAR(50) NULL,
    qtd_funcionarios INT NULL,
    capacidade_atendimento VARCHAR(150) NULL,
    area_atuacao VARCHAR(150) NULL,
    regiao_atendida VARCHAR(150) NULL,
    raio_atendimento_km INT NULL,
    valor_minimo DECIMAL(12,2) NULL,
    valor_medio DECIMAL(12,2) NULL,
    valor_maximo DECIMAL(12,2) NULL,
    forma_cobranca ENUM('Hora','Diaria','Evento','Mensal','Outro') NULL,

    observacoes TEXT NULL,

    criado_por INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (criado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_favorito (favorito),
    INDEX idx_nome (nome_fantasia),
    FULLTEXT INDEX ft_busca (nome_fantasia, razao_social, observacoes)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Endereço (1:1 por fornecedor, tabela separada por organização)
CREATE TABLE IF NOT EXISTS fornecedor_enderecos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fornecedor_id INT NOT NULL,
    cep VARCHAR(10) NULL,
    rua VARCHAR(180) NULL,
    numero VARCHAR(20) NULL,
    complemento VARCHAR(100) NULL,
    bairro VARCHAR(100) NULL,
    cidade VARCHAR(100) NULL,
    estado CHAR(2) NULL,
    pais VARCHAR(60) NOT NULL DEFAULT 'Brasil',
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE CASCADE,
    INDEX idx_cidade (cidade),
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contatos (1:N)
CREATE TABLE IF NOT EXISTS fornecedor_contatos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fornecedor_id INT NOT NULL,
    nome VARCHAR(150) NOT NULL,
    cargo VARCHAR(100) NULL,
    departamento VARCHAR(100) NULL,
    celular VARCHAR(20) NULL,
    whatsapp VARCHAR(20) NULL,
    telefone VARCHAR(20) NULL,
    email VARCHAR(150) NULL,
    observacoes TEXT NULL,
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Redes sociais (1:N)
CREATE TABLE IF NOT EXISTS fornecedor_redes_sociais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fornecedor_id INT NOT NULL,
    tipo ENUM('Instagram','Facebook','TikTok','LinkedIn','YouTube','Site','Portfolio','Google Maps') NOT NULL,
    url VARCHAR(255) NOT NULL,
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fornecedor <-> Categorias (N:N)
CREATE TABLE IF NOT EXISTS fornecedor_categorias (
    fornecedor_id INT NOT NULL,
    categoria_id INT NOT NULL,
    PRIMARY KEY (fornecedor_id, categoria_id),
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE CASCADE,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fornecedor <-> Serviços (N:N)
CREATE TABLE IF NOT EXISTS fornecedor_servicos (
    fornecedor_id INT NOT NULL,
    servico_id INT NOT NULL,
    PRIMARY KEY (fornecedor_id, servico_id),
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE CASCADE,
    FOREIGN KEY (servico_id) REFERENCES servicos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fornecedor <-> Tags (N:N)
CREATE TABLE IF NOT EXISTS fornecedor_tags (
    fornecedor_id INT NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (fornecedor_id, tag_id),
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Avaliações (cada avaliação = um conjunto de notas por critério, feita por um usuário numa data)
CREATE TABLE IF NOT EXISTS fornecedor_avaliacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fornecedor_id INT NOT NULL,
    criterio_id INT NOT NULL,
    nota TINYINT NOT NULL CHECK (nota BETWEEN 1 AND 5),
    avaliado_por INT NULL,
    comentario TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE CASCADE,
    FOREIGN KEY (criterio_id) REFERENCES criterios_avaliacao(id) ON DELETE CASCADE,
    FOREIGN KEY (avaliado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Documentos anexados
CREATE TABLE IF NOT EXISTS fornecedor_documentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fornecedor_id INT NOT NULL,
    tipo VARCHAR(60) NOT NULL,
    nome_original VARCHAR(255) NOT NULL,
    caminho_arquivo VARCHAR(255) NOT NULL,
    data_vencimento DATE NULL,
    enviado_por INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE CASCADE,
    FOREIGN KEY (enviado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Histórico de alterações (auditoria por fornecedor)
CREATE TABLE IF NOT EXISTS fornecedor_historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fornecedor_id INT NOT NULL,
    tipo_alteracao VARCHAR(60) NOT NULL,
    campo VARCHAR(80) NULL,
    valor_anterior TEXT NULL,
    valor_novo TEXT NULL,
    usuario_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_fornecedor_data (fornecedor_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Log de auditoria geral do sistema (todas as ações, não só de fornecedores)
CREATE TABLE IF NOT EXISTS auditoria_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    acao VARCHAR(100) NOT NULL,
    entidade VARCHAR(60) NULL,
    entidade_id INT NULL,
    ip VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- DADOS INICIAIS (seed) - catálogos sugeridos no briefing
-- ============================================================

INSERT IGNORE INTO categorias (nome) VALUES
('Premium'),('Bronze'),('Prata'),('Ouro'),('VIP'),('Estrategico'),
('Parceiro'),('Emergencial'),('Backup'),('Preferencial'),('Local'),('Nacional'),('Internacional');

INSERT IGNORE INTO servicos (nome) VALUES
('Som'),('Iluminacao'),('Painel de LED'),('Estrutura'),('Palco'),('Gerador'),
('Seguranca'),('Recepcionistas'),('Buffet'),('Bartender'),('Fotografia'),('Filmagem'),
('Drone'),('Cerimonial'),('Decoracao'),('Flores'),('Limpeza'),('Banheiros Quimicos'),
('Brinquedos'),('Transporte'),('Hospedagem'),('Shows'),('Artistas'),('Influenciadores'),
('Marketing'),('Producao'),('Staff'),('Outros');

INSERT IGNORE INTO tags (nome) VALUES
('Entrega rapida'),('Bom custo-beneficio'),('Excelente atendimento'),('Alta qualidade'),
('Recomendado'),('Urgente'),('Disponivel finais de semana'),('24 horas');

INSERT IGNORE INTO criterios_avaliacao (nome, ordem) VALUES
('Qualidade',1),('Preco',2),('Pontualidade',3),('Organizacao',4),('Atendimento',5),
('Flexibilidade',6),('Comunicacao',7),('Estrutura',8),('Equipamentos',9),('Limpeza',10),
('Comprometimento',11),('Agilidade',12),('Experiencia',13),('Profissionalismo',14);

-- Usuário administrador padrão
-- E-mail: admin@proventus.com.br | Senha: Proventus@2026 (TROCAR no primeiro acesso)
-- Hash gerado com password_hash() do PHP (bcrypt)
INSERT IGNORE INTO usuarios (id, nome, email, senha_hash, perfil, status) VALUES
(1, 'Administrador', 'admin@proventus.com.br', '$2y$10$6BQcD2PF63KeIcz4dOZ5eOq6CdpllOJFm7xnTzu2vdAKC8xGeVLju', 'Administrador', 'Ativo');
