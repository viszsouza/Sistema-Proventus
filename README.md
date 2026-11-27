# Sistema de Gestão de Fornecedores — Proventus Promoções

Sistema completo (backend PHP + MySQL + frontend HTML/CSS/JS) para cadastro,
busca e gestão de fornecedores, clientes e eventos da Proventus Promoções.

**Fase 1:** autenticação, dashboard com indicadores/gráficos e cadastro
completo de fornecedores (dados básicos, contatos, endereço, redes sociais,
informações comerciais, categorias/serviços/tags, avaliações por critério e
histórico de alterações).

**Fase 2 (esta entrega):** cadastro de **clientes**, módulo de **eventos**
(o serviço vendido a um cliente — com vendedor responsável e os fornecedores
vinculados a cada evento, cada um com seu serviço específico detalhado) e
uma tela de **logs de auditoria** para consultar quem fez cada alteração no
sistema.

## Estrutura de pastas

```
proventus-fornecedores/
├── database/
│   ├── schema.sql                          → schema da Fase 1 (fornecedores, usuários, catálogos)
│   └── schema_fase2_clientes_eventos.sql   → schema aditivo da Fase 2 (clientes, eventos)
├── backend/                → API PHP (PDO/MySQL, sem dependências externas)
│   ├── config.php          → conexão com banco (credenciais aqui ou por env vars)
│   ├── auth.php            → autenticação por token, auditoria
│   ├── catalogo.php        → helper de categorias/serviços/tags
│   ├── fornecedor_helpers.php
│   ├── cliente_helpers.php  → helper da ficha completa de cliente (Fase 2)
│   ├── evento_helpers.php   → helper da ficha completa de evento (Fase 2)
│   └── api/                → endpoints (login, dashboard, fornecedores, clientes, eventos, logs…)
└── frontend/                → HTML/CSS/JS puro, sem build step
    ├── index.html            → login
    ├── dashboard.html
    ├── fornecedores.html / fornecedor-form.html
    ├── clientes.html / cliente-form.html       → Fase 2
    ├── eventos.html / evento-form.html          → Fase 2
    ├── logs.html                                → Fase 2
    └── assets/
```

`frontend/` e `backend/` precisam ficar **lado a lado** (pastas irmãs) no
servidor — o frontend calcula o caminho da API de forma relativa
(`../backend/api/`), então funciona em qualquer domínio/subpasta sem
configuração extra.

## Instalação em hospedagem compartilhada (cPanel, etc.)

1. **Banco de dados:** crie um banco MySQL e um usuário com todas as
   permissões nesse banco (normalmente pelo painel da hospedagem).
2. **Importe os schemas, NESSA ORDEM:**
   ```
   mysql -u usuario -p banco < database/schema.sql
   mysql -u usuario -p banco < database/schema_fase2_clientes_eventos.sql
   ```
   (ou pelo phpMyAdmin, importando os dois arquivos em sequência). Isso cria
   todas as tabelas, os catálogos padrão e o usuário administrador inicial.
   O segundo arquivo é aditivo — se você já tinha a Fase 1 rodando em
   produção, pode importar só ele para adicionar clientes/eventos sem perder
   nenhum dado existente.
3. **Configure a conexão:** edite `backend/config.php` e ajuste `DB_HOST`,
   `DB_NAME`, `DB_USER`, `DB_PASS` com os dados reais do banco (ou defina
   essas variáveis de ambiente no painel da hospedagem, se disponível).
4. **Envie os arquivos:** suba as pastas `frontend/` e `backend/` para o
   servidor, mantendo-as lado a lado.
5. **Acesse:** abra `seudominio.com/frontend/index.html`.

## Acesso inicial

```
E-mail: admin@proventus.com.br
Senha:  Proventus@2026
```

**Troque essa senha assim que possível.**

## Rodando localmente para testes (sem hospedagem)

Requer PHP 8+ com extensão `pdo_mysql`, e um MySQL/MariaDB rodando.

```bash
mysql -u root -e "CREATE DATABASE proventus_fornecedores CHARACTER SET utf8mb4"
mysql -u root proventus_fornecedores < database/schema.sql
mysql -u root proventus_fornecedores < database/schema_fase2_clientes_eventos.sql

# Ajuste backend/config.php com as credenciais do seu MySQL local

php -S 127.0.0.1:8000
# Acesse http://127.0.0.1:8000/frontend/index.html
```

## Como funciona o módulo de Clientes + Eventos

- **Clientes** (`clientes.html`): cadastro de pessoa física ou jurídica, com
  contatos adicionais, endereço e origem (como conheceu a Proventus).
- **Eventos** (`eventos.html` / `evento-form.html`): representa um serviço
  vendido para um cliente. Cada evento tem:
  - o **cliente** (buscado por nome ao criar o evento);
  - o **vendedor responsável** (selecionado entre os usuários do sistema);
  - **status** do pipeline (Orçamento → Confirmado → Em andamento →
    Concluído / Cancelado);
  - uma lista de **fornecedores vinculados**, cada um com o serviço
    específico que vai prestar naquele evento, valor acordado e status
    (Pendente/Confirmado/Cancelado).
- Na ficha do **cliente**, a aba "Eventos / Serviços" lista todo o histórico
  de eventos daquele cliente.
- Na ficha do **fornecedor**, a aba "Eventos" mostra em quais eventos ele
  está envolvido e qual serviço presta em cada um — visão cruzada, útil para
  saber a disponibilidade e o histórico de um fornecedor.

## Sistema de logs (auditoria)

Toda ação relevante (login, criar/editar/excluir fornecedor, cliente ou
evento, avaliações) é registrada na tabela `auditoria_log`, com usuário, IP e
data/hora. A tela **Logs de auditoria** (`logs.html`, visível apenas para
Administrador e Gerente) permite filtrar por usuário, entidade, texto da
ação e período. Além disso, cada fornecedor, cliente e evento tem seu
próprio histórico detalhado (`fornecedor_historico`, `cliente_historico`,
`evento_historico`), visível na aba "Histórico" de cada ficha.

## Gestão de usuários (páginas ocultas)

Duas páginas ficam fora do menu e só são acessadas pelo link direto, e só
funcionam para quem estiver logado como **Administrador** (o backend também
bloqueia as requisições de outros perfis):

- `frontend/usuarios-novo.html` — cadastra um novo usuário (nome, e-mail,
  senha provisória e perfil).
- `frontend/usuarios-editar.html` — lista os usuários, permite alterar nome,
  e-mail, perfil e status (Ativo/Inativo) e **trocar a senha** (opcional).
  Ao trocar a senha, desativar ou mudar o perfil de um usuário, as sessões
  abertas dele são encerradas. O administrador não consegue rebaixar nem
  desativar a própria conta (evita se trancar fora do sistema). Toda edição
  é registrada nos logs de auditoria (sem gravar a senha).

## Perfis de usuário

`Administrador`, `Gerente`, `Financeiro`, `Producao`, `Comercial`,
`Operacional`, `Visualizador`. Administrador, Gerente e Comercial podem
criar/editar clientes e eventos; Administrador, Gerente, Comercial e
Operacional podem criar/editar fornecedores; apenas Administrador pode
excluir clientes/fornecedores (eventos também podem ser excluídos por
Gerente). A tela de Logs é restrita a Administrador e Gerente.

## Próximas fases (ainda não implementadas)

- Gestão de usuários com painel administrativo completo
- Upload de documentos e galeria de fotos por fornecedor/evento
- Módulo financeiro (parcelas, contratos, notas fiscais)
- Agenda/calendário visual e lembretes automáticos
- Comparador de fornecedores lado a lado
- Importação/exportação (Excel, CSV, PDF)
- Notificações
- Autenticação em dois fatores (2FA)

## Notas técnicas

- Autenticação via Bearer token (tabela `auth_tokens`, expira em 12h) — sem
  JWT nem dependências externas.
- O seletor de fornecedores dentro do formulário de evento carrega até 100
  fornecedores cadastrados (ordenados por nome). Se a base crescer muito
  além disso, vale trocar por um campo de busca assíncrona (o padrão já
  usado na seleção de cliente do mesmo formulário).
- A tabela `fornecedor_documentos` já existe no schema, pronta para quando o
  upload de documentos for implementado.

