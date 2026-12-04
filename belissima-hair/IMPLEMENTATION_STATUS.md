# Status da implementação (03/12/2026)

## Diagnóstico (Fase 1)
- Tecnologias: HTML5 + CSS3 estáticos. Sem JavaScript, framework, PHP, autenticação ou armazenamento no navegador.
- Única funcionalidade que precisa de persistência: formulário de agendamento (`#booking-form`).
- Estratégia: PHP 8 + PDO no XAMPP, API JSON, front com `fetch`.
- Backup dos originais: `_backup_original/` (index.html, style.css).

## Concluído e testado (ambiente de teste: MariaDB 10.11 + PHP 8.3 embutido, Linux)
- schema.sql importa e reimporta sem erro; 7 tabelas; acentos em utf8mb4 OK.
- API: serviços lidos do banco; pedido válido grava; duplicado detectado; sem CSRF 403; campos inválidos 422; dia fechado recusado; GET 405; honeypot.
- SQL injection: string maliciosa gravada como texto literal, tabelas intactas.
- Painel: sem login não mostra dados; login errado/sem CSRF recusado; login ok; busca/filtro; status só com CSRF; XSS escapado; bloqueio após 5 tentativas; hash bcrypt; log de atividades.
- `tests/smoke_test.sh`: 7/7 OK.

## NÃO testado (faça manualmente)
- Execução no seu XAMPP/Apache (testei com `php -S`, que não lê `.htaccess`). Confirme que `http://localhost/belissima-hair/.env` e `/src/` retornam 404/403.
- Navegador real: preenchimento do formulário, mensagens visuais, abertura do WhatsApp, layout mobile.
- Cookie `Secure` em HTTPS.

## Problemas preexistentes (não corrigidos, fora do escopo)
- HTML referencia `images/logo.png`; só existia `logo.jpg`. Criei `images/logo.png` (cópia convertida); o `logo.jpg` foi mantido.
- CSS usa fontes "Inter", "Gabriola" e "Sylfaen" sem carregá-las (cai no fallback do sistema).
- Rodapé: "© 2026 Ridgeline Studio, an invented company" e links "Verificações" parecem texto de template.
- Estatísticas (98%, 9 em 10…) são texto fixo.

## Alterações no site original
- `index.html`: `<form>` ganhou `id` e `novalidate`; botão passou de `type="button"` para `type="submit"`; adicionados campo honeypot, `<p id="booking-feedback">` e `<script src="assets/booking.js">`.
- `style.css`: acrescentado bloco no final (feedback, erros, honeypot). Nada existente foi alterado.

## Pendências suas
1. Preencher `.env` (senha do banco e `WHATSAPP_NUMBER` real). 2. Criar o usuário `belissima_app` e o administrador. 3. Testar no navegador.


# Publicação (GitHub + Vercel) — 03/12/2026

## Decisões e itens descartados por incoerência com o projeto
- **API oficial do WhatsApp (token, phone number id, verify token)**: descartado. O projeto só abre um link `wa.me` com a mensagem pronta; não envia mensagens por API.
- **Uploads/fotos/armazenamento de arquivos**: descartado. Não há upload; as imagens são estáticas e vão no repositório.
- **Relatórios e cadastro manual de clientes**: não existem no projeto e não foram inventados. Clientes são criados a partir dos pedidos; o painel lista, filtra e altera status.
- **Caminho `D:\...`, XAMPP e `.htaccess` na Vercel**: não se aplicam; o `Caddyfile` faz o bloqueio de `src/`, `database/`, `.env` etc.
- **Dados reais/produção**: nenhum dado local foi copiado.

## Alterações para rodar na Vercel
- `Dockerfile.vercel`, `Caddyfile`, `.dockerignore` (FrankenPHP, PHP 8.4, `pdo_mysql`).
- Sessões em MySQL (`sessions`, `src/DbSessionHandler.php`), pois disco não é compartilhado entre instâncias.
- Logs em stderr com `APP_ENV=production`; IP do cliente via `X-Forwarded-For` com `TRUST_PROXY=true`; cookie `Secure` atrás do proxy; TLS do banco com `DB_SSL=true`.
- Testes locais após as mudanças: smoke test 7/7 e login do painel com sessão em banco OK.

## Estado da publicação
- Vercel: conta autenticada (plano Hobby). GitHub: **não autenticado** neste ambiente (`GH_TOKEN` inválido) → repositório ainda não criado nem enviado.
- Imagem Docker **não foi construída** aqui (sem daemon Docker); será validada no primeiro build da Vercel.
- Banco de produção: **não criado** (depende da sua escolha e autorização; pode haver custo).
- Projeto Vercel, variáveis, Preview e Produção: pendentes dos itens acima. Nada foi declarado como testado em produção.
