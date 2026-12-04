# Belíssima Hair — site com agendamento integrado ao MySQL

Site original (HTML/CSS) preservado. O formulário "Marque seu horário" agora grava no MySQL e abre o WhatsApp com o pedido pronto. Há um painel simples para ver e atualizar os pedidos.

## Arquitetura
- **Frontend**: `index.html` + `style.css` (design original) + `assets/booking.js` (envio por `fetch`, validação, mensagens, anti-duplo-clique).
- **Backend**: PHP 8 + PDO (consultas preparadas) em `api/` (JSON) e `src/` (conexão, segurança, regras).
- **Banco**: MySQL/MariaDB, base `belissima_hair` (`database/schema.sql`).
- **Painel**: `admin/index.php` (login, busca, filtro e alteração de status).

```
index.html  style.css  images/  assets/booking.js
api/        csrf.php  services.php  appointments.php
admin/      index.php
src/        bootstrap.php Env.php Database.php Security.php AppointmentService.php
database/   schema.sql  README.md
scripts/    create_admin.php
tests/      smoke_test.sh
.env.example  .htaccess  IMPLEMENTATION_STATUS.md
```

## Como rodar no XAMPP (Windows)
1. Copie a pasta do projeto para `C:\xampp\htdocs\belissima-hair\`.
2. No XAMPP Control Panel, inicie **Apache** e **MySQL**.
3. Abra `http://localhost/phpmyadmin/` → aba **Importar** → escolha `database/schema.sql` → Executar.
4. No phpMyAdmin → **SQL**, crie um usuário de aplicação (troque a senha):
   ```sql
   CREATE USER 'belissima_app'@'localhost' IDENTIFIED BY 'SUA_SENHA_FORTE';
   GRANT SELECT, INSERT, UPDATE, DELETE ON belissima_hair.* TO 'belissima_app'@'localhost';
   ```
5. Copie `.env.example` para `.env` e preencha `DB_USER`, `DB_PASS` e `WHATSAPP_NUMBER` (ex.: `5511999998888`).
6. Crie o administrador (no terminal, dentro da pasta do projeto): `C:\xampp\php\php.exe scripts\create_admin.php seu_usuario`
7. Acesse `http://localhost/belissima-hair/` e o painel em `http://localhost/belissima-hair/admin/`.

## Deploy (GitHub + Vercel)
- **PHP na Vercel**: contêiner FrankenPHP (`Dockerfile.vercel` + `Caddyfile`), conforme o guia oficial [Deploy PHP on Vercel with Docker](https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker). A Vercel detecta `Dockerfile.vercel` e usa o preset *Container*; não há `vercel.json`.
- **Disco não é durável** na Vercel: por isso as sessões ficam na tabela `sessions` (MySQL) e os logs vão para stderr em produção. Nenhum dado permanente é gravado em arquivo.
- **Banco**: precisa ser um MySQL externo com TLS (a Vercel não alcança o MySQL do seu PC). Importe `database/schema.sql` nele e crie o administrador apontando o `.env` local para esse banco: `php scripts/create_admin.php usuario`.
- **Variáveis no painel da Vercel** (Settings → Environment Variables; separe Preview e Production): `APP_ENV=production`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSL=true`, `TRUST_PROXY=true`, `WHATSAPP_NUMBER`.
- **Deploy automático**: conectado o repositório GitHub, cada push em `main` gera deploy de produção e os demais branches geram Preview.
- **Voltar versão**: painel Vercel → Deployments → versão anterior → *Promote to Production* (ou `git revert` + push).
- **Diagnóstico**: 502 = falha ao iniciar o contêiner (veja Runtime Logs); erro 500 no formulário = variáveis do banco/TLS; "Sessão expirada" repetido = tabela `sessions` ausente.

## Testar
Com o servidor rodando: `bash tests/smoke_test.sh http://localhost/belissima-hair` (Git Bash/WSL), ou teste manualmente: envie o formulário, confira em phpMyAdmin a tabela `appointment_requests` e no painel.

## Erros comuns
- **"Não foi possível carregar/enviar"**: confira `.env` (usuário/senha) e se o MySQL está ligado; veja `logs/app.log`.
- **"Sessão expirada"**: recarregue a página (cookie de sessão/CSRF).
- **Porta 80/3306 ocupada**: mude a porta no XAMPP e use `http://localhost:PORTA/`.
- **Imagens/estilo sem carregar**: abra pela URL `http://localhost/...`, não pelo arquivo direto.

## Segurança implementada
Consultas preparadas, `password_hash`/`password_verify`, CSRF (formulário e painel), escape de saída (XSS), validação no servidor, limite de pedidos por IP e de tentativas de login, honeypot anti-robô, cookie de sessão `HttpOnly`+`SameSite`, `.env` e código bloqueados via `.htaccess`, erros internos só em `logs/app.log`.
