# Bluefy Backend

API REST Laravel para autenticação, catálogo musical e playlists do Bluefy. A pesquisa e descoberta continuam usando a Deezer; faixas adicionadas a playlists são persistidas no catálogo local.

## Requisitos

- PHP 8.3 ou superior
- Composer
- MySQL para desenvolvimento local ou produção
- Node.js e npm para compilar os assets do Frontend

## Instalação local

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Configure `DB_*` no `.env`, então execute:

```powershell
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

A API local fica em `http://localhost:8000/api`. Configure `Frontend/.env` com `VITE_API_URL=http://localhost:8000/api`. Em outro terminal, instale e compile o Frontend seguindo seu README.

O seed cria dados fictícios e uma conta de demonstração administradora local (`demo@bluefy.local` / `password`) para testar CRUD no Postman. Execute o seed apenas em desenvolvimento; nunca reutilize essa conta em produção.

Para permitir escrita no catálogo, promova uma conta confiável a administradora após o cadastro. O procedimento de produção está em [docs/deploy.md](docs/deploy.md). Playlists continuam privadas por usuário.

## Verificação

```powershell
php artisan test
```

Os testes configuram SQLite em memória e Mail fake. Não apontam para o MySQL configurado no `.env`.

## API e deploy

- Endpoints, formatos, autenticação e uploads: [docs/api.md](docs/api.md)
- Preparação de produção: [docs/deploy.md](docs/deploy.md)
- Collection importável: [postman/Bluefy.postman_collection.json](postman/Bluefy.postman_collection.json)

O `.env` contém segredos e não deve ser commitado. Configure os valores por ambiente no provedor de hospedagem.
