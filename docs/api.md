# Bluefy API

Base local: `http://localhost:8000/api`. Configure `VITE_API_URL` no Frontend para apontar para essa base. A API responde JSON. Rotas privadas recebem `Authorization: Bearer <token>` e `Accept: application/json`.

## Autenticação

| Método | Endpoint | Acesso | Corpo principal |
|---|---|---|---|
| POST | `/register` | Público | `name`, `email`, `password`, `password_confirmation` |
| POST | `/login` | Público | `email`, `password` |
| GET | `/user` | Bearer | — |
| POST | `/logout` | Bearer | — |

Cadastro e login retornam `token` e `user`. O Frontend salva o token no navegador e o envia como Bearer. Logout revoga o token usado na requisição.

## Catálogo

Artistas, álbuns e músicas têm listagem e detalhes públicos. Criar, alterar e excluir requer token de administrador (`is_admin=true`). Contas públicas são sempre criadas com `is_admin=false`.

| Recurso | Endpoints |
|---|---|
| Artistas | `GET /artists?search=nome&page=1`, `GET /artists/{id}`, `POST /artists`, `PUT/PATCH /artists/{id}`, `DELETE /artists/{id}` |
| Álbuns | `GET /albums?search=nome&artist_id=1&page=1`, `GET /albums/{id}`, `POST /albums`, `PUT/PATCH /albums/{id}`, `DELETE /albums/{id}` |
| Músicas | `GET /songs?search=nome&artist_id=1&album_id=1&page=1`, `GET /songs/{id}`, `POST /songs`, `PUT/PATCH /songs/{id}`, `DELETE /songs/{id}` |

Listagens paginam 15 registros por página. Resources retornam `data`, `links` e `meta`. Song usa `title`, `title_short`, `duration` em segundos, `duration_formatted` em `MM:SS`, `preview`, artista, álbum e `audio_url`.

## Playlists

Todas as rotas abaixo exigem Bearer token e só permitem acesso às playlists do usuário autenticado.

| Método | Endpoint | Uso |
|---|---|---|
| GET | `/playlists?search=nome&page=1` | Listar playlists próprias |
| POST | `/playlists` | Criar com `name`, `description` opcional e `image` opcional |
| GET | `/playlists/{id}` | Ver playlist e faixas |
| PUT/PATCH | `/playlists/{id}` | Alterar nome, descrição ou imagem |
| DELETE | `/playlists/{id}` | Excluir logicamente a playlist e remover vínculos do pivô |
| GET | `/playlists/{id}/songs?page=1` | Listar faixas |
| POST | `/playlists/{id}/songs` | Adicionar música local por `song_id` ou faixa Deezer por metadados |
| DELETE | `/playlists/{id}/songs/{songId}` | Remover faixa |

Exemplo de faixa Deezer:

```json
{
  "deezer_id": 123456,
  "title": "Faixa exemplo",
  "duration": 210,
  "preview": "https://cdn.example/preview.mp3",
  "artist": { "id": 789, "name": "Artista exemplo" },
  "album": { "id": 456, "title": "Álbum exemplo", "cover": "https://cdn.example/capa.jpg" }
}
```

Uma nova associação retorna HTTP 201; ao enviar novamente uma faixa já ligada à playlist retorna HTTP 200 sem duplicar a associação.

## Uploads

Use `multipart/form-data`. Capas de álbuns: campo `cover`, JPG/PNG/WebP, até 5 MB. Imagens de playlist: `image`, mesmos tipos e limite. Arquivo MP3 próprio: `audio`, até 20 MB. Os caminhos ficam no disk `public`; execute `php artisan storage:link` no ambiente e configure um storage persistente ou S3 no deploy.

## E-mail de boas-vindas

O cadastro dispara `WelcomeMail` para o endereço recém-cadastrado. O remetente é `Bluefy <bluefy@gmail.com>`. Para desenvolvimento e apresentação, configure o Mailtrap Email Sandbox com `MAIL_MAILER=smtp`, `MAIL_HOST=sandbox.smtp.mailtrap.io`, `MAIL_PORT=2525` e o usuário/senha SMTP copiados da aba Integration do seu inbox em `MAIL_USERNAME` e `MAIL_PASSWORD`. O Sandbox captura as mensagens para inspeção e não as entrega às caixas reais. As credenciais são individuais e não devem ser versionadas.

## Erros

Respostas de erro da API são JSON. Validação retorna HTTP 422 com `message` e `errors`; erros comuns usam 400, 401, 403, 404 e 500. Exemplo:

```json
{
  "message": "Os dados enviados são inválidos.",
  "errors": { "name": ["The name field is required."] }
}
```

## Postman

Importe `postman/Bluefy.postman_collection.json`. Defina `baseUrl`; execute Login para preencher a variável de coleção `token`. Para as rotas de escrita do catálogo, use uma conta promovida a administradora. A collection contém categorias de autenticação, artistas, álbuns, músicas e playlists, incluindo uploads e pesquisa.

## Testes

`php artisan test` usa SQLite em memória segundo `phpunit.xml`; não use `migrate:fresh` em banco compartilhado. Os testes de feature cobrem autenticação, tokens, isolamento de playlists, CRUD de catálogo, busca/paginação, upload e CORS.
