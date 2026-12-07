# Preparação para produção

Este guia descreve a configuração necessária para Railway, Render ou Fly.io. Ainda é necessário escolher o provedor, criar os serviços e inserir os valores de ambiente no painel do provedor; nenhum deploy é executado por este repositório.

## Variáveis obrigatórias

Configure no serviço do backend:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=<gerada com php artisan key:generate --show>
APP_URL=https://<dominio-publico-da-api>
FRONTEND_URL=https://<dominio-publico-do-frontend>
DB_CONNECTION=mysql
DB_HOST=<host-do-mysql>
DB_PORT=3306
DB_DATABASE=<database>
DB_USERNAME=<usuario>
DB_PASSWORD=<segredo>
FILESYSTEM_DISK=public
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=<usuario-smtp-do-inbox>
MAIL_PASSWORD=<senha-smtp-do-inbox>
MAIL_FROM_ADDRESS=bluefy@gmail.com
MAIL_FROM_NAME=Bluefy
```

As credenciais do Email Sandbox ficam na aba Integration do inbox Mailtrap. O Sandbox captura mensagens para teste e não entrega para usuários reais; para produção, use um serviço de envio com domínio remetente verificado. Nunca publique valores reais de `APP_KEY`, banco ou SMTP no GitHub, collection ou documentação. `.env` já está no `.gitignore`; mantenha apenas placeholders em exemplos.

## Banco, storage e comandos

1. Crie um banco MySQL gerenciado e aplique migrations pelo release/deploy command usando `php artisan migrate --force`.
2. Configure um volume persistente montado para `storage/app/public` ou um bucket S3; disco efêmero não preserva uploads entre reinícios.
3. Crie o link `public/storage` com `php artisan storage:link` quando usar filesystem local persistente.
4. Garanta escrita em `storage` e `bootstrap/cache`.
5. Compile o Frontend apontando `VITE_API_URL` para `https://<dominio-publico-da-api>/api`.
6. Use HTTPS e atualize `FRONTEND_URL` com a origem exata do frontend para CORS.
7. Promova a conta responsável pelo catálogo após ela se cadastrar, usando Tinker no ambiente de produção: `php artisan tinker --execute='\App\Models\User::where("email", "admin@seu-dominio.com")->firstOrFail()->forceFill(["is_admin" => true])->save();'`. Nunca aceite `is_admin` enviado pelo formulário de cadastro.

Não execute `php artisan db:seed` em produção: o seed local cria conta de demonstração e dados fictícios.

Adapte os comandos ao provedor escolhido. Não use `migrate:fresh` em produção.

## Antes de liberar tráfego

- Confirme `/up` e as rotas `/api` pela URL pública.
- Verifique login, cadastro, isolamento de playlists e upload com uma conta de teste.
- Confirme que `APP_DEBUG=false` e que o `.env` não está versionado.
- Configure backups do banco e retenção do bucket/volume.
- Configure SMTP e confirme recebimento de uma mensagem de boas-vindas.

O estado atual do repositório não prova a existência de ambiente remoto, banco remoto, bucket, credenciais SMTP ou deploy publicado.
