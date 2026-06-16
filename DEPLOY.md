# Deploy CRM Munó

Este documento descreve um fluxo manual de publicação via SSH/SCP para o subdomínio:

```txt
https://crmuno.muno.com.br
```

Não criar `/passo-a-passo` neste projeto. Este repositório contém somente o CRM real.

## PHP 8.2 somente no subdomínio

O servidor principal atualmente usa PHP 7.4 e essa versão global não deve ser alterada, pois pode afetar outros projetos.

Para produção, configure PHP 8.2 apenas no subdomínio `crmuno.muno.com.br`, se o painel da Hostinger permitir seleção por domínio ou subdomínio.

Orientação:

1. Acesse o hPanel da Hostinger.
2. Procure a opção de versão PHP por domínio, subdomínio ou pasta.
3. Selecione PHP 8.2 somente para `crmuno.muno.com.br`.
4. Não altere a versão global do servidor.
5. Se existir uma opção de handler PHP por pasta ou domínio, use apenas depois de confirmar que ela não afeta outros projetos.

O projeto está preparado para PHP 8.2, mas o Codex não deve assumir acesso ao hPanel nem alterar configurações da hospedagem automaticamente.

## Pasta pública

A raiz pública do subdomínio deve apontar para a pasta equivalente a:

```txt
public_html/
```

As pastas abaixo não devem ser acessíveis diretamente pelo navegador:

- `app/`
- `config/`
- `database/`
- `storage/`
- `docker/`

Se a Hostinger exigir uma pasta pública específica para o subdomínio, envie o conteúdo de `public_html/` para essa raiz pública e mantenha as demais pastas um nível acima quando possível.

## Fluxo manual via SSH/SCP

1. Teste localmente com Docker:

```bash
docker compose up -d --build
```

2. Confirme que localmente funcionam:

- `http://localhost:8080/`
- `http://localhost:8080/login`
- `http://localhost:8080/dashboard`
- login admin;
- logout;
- conexão PDO.

3. No painel da hospedagem, confirme que `crmuno.muno.com.br` aponta para a pasta correta.

4. Configure PHP 8.2 somente no subdomínio `crmuno.muno.com.br`.

5. Envie os arquivos por SSH/SCP sem sobrescrever outros projetos.

Exemplo genérico:

```bash
scp -r app config database public_html storage usuario@servidor:/caminho/do/crmuno/
```

6. Ajuste permissões:

```bash
find /caminho/do/crmuno -type d -exec chmod 755 {} \;
find /caminho/do/crmuno -type f -exec chmod 644 {} \;
chmod -R 755 /caminho/do/crmuno/storage
```

Use `775` em `storage/` somente se a hospedagem exigir escrita pelo usuário do servidor web.

7. Crie o banco MySQL de produção no painel da Hostinger.

8. Configure `config/database.php` para ler as credenciais de produção por variáveis de ambiente, quando disponíveis, ou ajuste temporariamente os valores de produção com cuidado.

Variáveis esperadas:

```txt
DB_HOST
DB_PORT
DB_DATABASE
DB_USERNAME
DB_PASSWORD
DB_CHARSET
APP_ENV
APP_DEBUG
APP_URL
```

Em produção:

```txt
APP_ENV=production
APP_DEBUG=false
APP_URL=https://crmuno.muno.com.br
```

9. Rode as migrations manualmente no banco de produção, nesta ordem:

- `database/migrations/001_create_usuarios.sql`
- `database/migrations/002_create_vendedores.sql`
- `database/migrations/003_create_arquitetos.sql`

10. Crie o usuário admin inicial.

Você pode usar `database/seeds/admin_user.sql` como ponto de partida, mas troque a senha imediatamente após o primeiro acesso.

11. Teste em produção:

- `/`
- `/login`
- `/dashboard`
- logout;
- conexão PDO;
- versão PHP do subdomínio.

## Segurança antes de produção

- Não deixe `APP_DEBUG=true` em produção.
- Troque a senha inicial do admin.
- Confirme que `public_html/` é a única pasta pública.
- Confirme que arquivos `.sql`, `.log`, `.env`, `composer.json` e `composer.lock` não são servidos pelo navegador.
- Ative HTTPS no subdomínio.
- Com HTTPS ativo, mantenha cookies de sessão seguros para produção.

## Observações

Não implementar ainda:

- funil;
- orçamento;
- eventos;
- Círculo Munó;
- importação;
- integrações externas.

Esses módulos devem ser adicionados depois que cadastros, permissões e escopos por usuário estiverem consolidados.
