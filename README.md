<h1 align="center">Comparação de Desempenho de APIs</h1>

<p align="center">
  <strong>Estudo comparativo de três APIs REST equivalentes, em PHP, Python e C#, sob carga e estresse.</strong>
</p>

<p align="center">
  O mesmo CRUD de usuários foi implementado em Lumen, FastAPI e ASP.NET Core. Cada API roda em duas instâncias atrás de um gateway NGINX com balanceamento de carga, e os testes foram feitos com Apache JMeter.
</p>

<p align="center">
  <img alt="Lumen 11" src="https://img.shields.io/badge/Lumen-11-E74430?logo=lumen&logoColor=white">
  <img alt="PHP 8.2" src="https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white">
  <img alt="FastAPI 0.111" src="https://img.shields.io/badge/FastAPI-0.111-009688?logo=fastapi&logoColor=white">
  <img alt="Python 3.11" src="https://img.shields.io/badge/Python-3.11-3776AB?logo=python&logoColor=white">
  <img alt=".NET 8" src="https://img.shields.io/badge/.NET-8-512BD4?logo=dotnet&logoColor=white">
  <img alt="PostgreSQL 15" src="https://img.shields.io/badge/PostgreSQL-15-4169E1?logo=postgresql&logoColor=white">
  <img alt="NGINX" src="https://img.shields.io/badge/NGINX-gateway-009639?logo=nginx&logoColor=white">
  <img alt="Docker Compose" src="https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white">
</p>

---

## Sumário

- [Visão geral](#visão-geral)
- [Resultados](#resultados)
- [Arquitetura e tecnologias](#arquitetura-e-tecnologias)
- [Como executar](#como-executar)
- [Como testar](#como-testar)
- [API](#api)
- [Estrutura do projeto](#estrutura-do-projeto)
- [Modelo de dados](#modelo-de-dados)
- [Autores](#autores)

## Visão geral

Trabalho acadêmico do curso de Ciência da Computação da Universidade de Passo Fundo (UPF), desenvolvido em novembro e dezembro de 2025. O objetivo é comparar o comportamento de três frameworks que executam as mesmas operações na mesma infraestrutura.

| API | Linguagem | Prefixo no gateway |
|---|---|---|
| **Lumen** | PHP | `/` (padrão) |
| **FastAPI** | Python | `/api_python` |
| **ASP.NET Core** | C# | `/api_csharp` |

A metodologia e a análise completas estão no [artigo em PDF](docs/Artigo_Comparacao_Api%27s.pdf).

## Resultados

### Teste de carga

Cinco etapas com 10, 30, 50, 100 e 150 requisições simultâneas, 340 no total.

| API | Tempo médio | Throughput | Erros |
|---|---:|---:|---:|
| FastAPI | **8 ms** | 3,4 req/s | 0% |
| ASP.NET Core | 14 ms | 2,8 req/s | 0% |
| Lumen | 24 ms | **3,7 req/s** | 0% |

### Teste de estresse

24.800 requisições por API.

| API | Tempo médio | Tempo máximo | Throughput | Erros |
|---|---:|---:|---:|---:|
| FastAPI | **2.821 ms** | 27.117 ms | **111,7 req/s** | **0%** |
| ASP.NET Core | 7.795 ms | 60.564 ms | 77,2 req/s | 4,84% |
| Lumen | 11.576 ms | **24.642 ms** | 87,7 req/s | 6,51% |

### Consumo de recursos

Uso de cada instância durante os testes, medido com `docker stats`.

| API | CPU (instâncias 1 e 2) | Memória (instâncias 1 e 2) |
|---|---:|---:|
| FastAPI | 36,60% e 42,23% | 49,27 e 48,44 MiB |
| ASP.NET Core | 73,24% e 56,14% | 158,2 e 139,2 MiB |
| Lumen | 91,21% e 86,97% | 33,5 e 37,54 MiB |

### Condições dos testes

- Lumen e ASP.NET Core gravam no PostgreSQL. A FastAPI grava em um arquivo SQLite dentro de cada instância, sem acesso ao banco pela rede.
- Lumen e FastAPI gravam a senha com hash bcrypt. A API em C# grava a senha sem hash.
- Os testes usaram o Lumen 10. O projeto foi atualizado depois para o Lumen 11, porque a versão anterior não instala mais com o Composer atual.

### Capturas dos testes

As imagens foram extraídas do artigo e ficam em [`docs/screenshots`](docs/screenshots).

**JMeter: teste de estresse**

| API | Resultado |
|---|---|
| FastAPI | ![Estresse FastAPI](docs/screenshots/01-estresse-fastapi.png) |
| ASP.NET Core | ![Estresse ASP.NET Core](docs/screenshots/02-estresse-csharp.png) |
| Lumen | ![Estresse Lumen](docs/screenshots/03-estresse-lumen.png) |

**Docker stats: consumo de recursos**

| API | Resultado |
|---|---|
| FastAPI | ![Recursos FastAPI](docs/screenshots/04-recursos-fastapi.png) |
| ASP.NET Core | ![Recursos ASP.NET Core](docs/screenshots/06-recursos-csharp.png) |
| Lumen | ![Recursos Lumen](docs/screenshots/05-recursos-lumen.png) |

## Arquitetura e tecnologias

```
                        ┌────────────────────┐
                        │  Cliente / JMeter  │
                        └─────────┬──────────┘
                                  │ HTTP :8080
                        ┌─────────▼──────────┐
                        │   Gateway NGINX    │
                        │   (round-robin)    │
                        └─────────┬──────────┘
          ┌───────────────────────┼───────────────────────┐
          │ /                     │ /api_python           │ /api_csharp
┌─────────▼──────────┐  ┌─────────▼──────────┐  ┌─────────▼──────────┐
│  Lumen (PHP-FPM)   │  │ FastAPI (Uvicorn)  │  │ ASP.NET (Kestrel)  │
│    2 instâncias    │  │    2 instâncias    │  │    2 instâncias    │
└─────────┬──────────┘  └─────────┬──────────┘  └─────────┬──────────┘
          │             ┌─────────▼──────────┐            │
          │             │ SQLite (1 por      │            │
          │             │ instância)         │            │
          │             └────────────────────┘            │
          │             ┌────────────────────┐            │
          └─────────────▶   PostgreSQL 15    ◀────────────┘
                        └────────────────────┘
```

| Camada | Tecnologias |
|---|---|
| Gateway | NGINX como proxy reverso e balanceador |
| API PHP | Lumen 11, PHP 8.2 (FPM), Eloquent ORM |
| API Python | FastAPI, Python 3.11, Uvicorn, sqlite3 |
| API C# | ASP.NET Core 8, Entity Framework Core 8 |
| Banco de dados | PostgreSQL 15 (Lumen e ASP.NET Core) e SQLite (FastAPI) |
| Infraestrutura | Docker e Docker Compose |
| Testes de desempenho | Apache JMeter |

## Como executar

### Pré-requisitos

- [Docker](https://docs.docker.com/get-docker/) e Docker Compose v2
- Git

### 1. Clonar o repositório

```bash
git clone https://github.com/JoaohCalza/api-performance-comparison.git
cd api-performance-comparison
```

### 2. Subir os containers

```bash
docker compose up -d --build
```

As tabelas são criadas automaticamente quando as APIs sobem.

| Serviço | URL |
|---|---|
| Lumen | http://localhost:8080/users |
| FastAPI | http://localhost:8080/api_python/users |
| ASP.NET Core | http://localhost:8080/api_csharp/users |

O PostgreSQL só é acessível pela rede interna do Docker.

### Comandos úteis

```bash
docker compose ps                                        # estado dos containers
docker compose logs -f gateway                           # logs do gateway
docker stats                                             # CPU e memória por container
docker compose exec postgres psql -U postgres masterdb   # acessar o banco
docker compose down                                      # parar os containers
docker compose down -v                                   # parar e apagar o banco
```

## Como testar

### Requisições

Os exemplos usam o Lumen. Para testar as outras APIs, troque `/users` por `/api_python/users` ou `/api_csharp/users`. Na API em C#, o campo `user` se chama `userName`.

```bash
# Criar
curl -X POST http://localhost:8080/users \
  -H "Content-Type: application/json" \
  -d '{"name": "Maria Silva", "email": "maria@email.com", "user": "maria", "password": "123456"}'

# Listar e buscar por ID
curl http://localhost:8080/users
curl http://localhost:8080/users/1

# Atualizar
curl -X PUT http://localhost:8080/users/1 \
  -H "Content-Type: application/json" \
  -d '{"name": "Maria Souza", "email": "maria.souza@email.com", "user": "maria", "password": "654321"}'

# Remover
curl -X DELETE http://localhost:8080/users/1
```

### Testes automatizados do Lumen

Exigem PHP 8.2 ou superior, com a extensão `pdo_sqlite`, e Composer. Usam SQLite em memória e não tocam o banco do projeto.

```bash
cd api_php/lumen
composer install
vendor/bin/phpunit
```

## API

| Método | Endpoint | Descrição |
|---|---|---|
| `POST` | `/users` | Cria um usuário |
| `GET` | `/users` | Lista os usuários |
| `GET` | `/users/{id}` | Busca um usuário |
| `PUT` | `/users/{id}` | Atualiza um usuário |
| `DELETE` | `/users/{id}` | Remove um usuário |

O corpo do `POST` e do `PUT` tem os campos `name`, `email`, `user` (`userName` na API em C#) e `password`. Lumen e FastAPI não devolvem a senha nas respostas; a API em C# devolve.

Como cada instância da FastAPI tem o próprio SQLite e o gateway alterna entre as duas, um usuário criado em uma instância não é encontrado quando a outra atende a requisição.

As operações são as mesmas, mas alguns comportamentos variam:

| Situação | Lumen | FastAPI | ASP.NET Core |
|---|:---:|:---:|:---:|
| Usuário criado | `201` | `200` | `201` |
| Usuário removido | `200` | `200` | `204` |
| Usuário inexistente | `404` | `404` | `404` |
| ID em formato inválido | `404` | `422` | `400` |
| Campo obrigatório ausente no `POST` | `422` | `422` | aceito |
| E-mail ou login repetido | `422` | `400` | aceito |
| `PUT` só com alguns campos | mantém os demais | `422` | apaga os demais |

## Estrutura do projeto

```
api-performance-comparison/
├── api_php/
│   ├── lumen/                   # API em Lumen
│   │   ├── app/                 # Controller e model de usuários
│   │   ├── database/migrations/ # Tabela users
│   │   ├── routes/web.php       # Rotas
│   │   └── tests/               # Testes automatizados
│   └── Dockerfile
├── api_Python/                  # API em FastAPI
│   ├── main/main.py             # Rotas, modelos e acesso ao banco
│   └── Dockerfile
├── api_csharp1/                 # API em ASP.NET Core
│   ├── controllers/             # Endpoints
│   ├── Data/                    # Contexto do Entity Framework
│   ├── Migrations/              # Tabela Users
│   ├── Models/                  # Entidade User
│   └── Dockerfile
├── gateway/                     # Configuração do NGINX
├── docs/                        # Artigo e capturas dos testes
└── docker-compose.yml           # Gateway, banco e duas instâncias de cada API
```

## Modelo de dados

Cada API tem a própria tabela, então os usuários criados em uma não aparecem nas outras.

| Tabela | API | Banco | Campos |
|---|---|---|---|
| `users` | Lumen | PostgreSQL | `id`, `name`, `email`, `user`, `password`, `created_at`, `updated_at` |
| `users` | FastAPI | SQLite, um por instância | `id`, `name`, `email`, `user`, `password` |
| `Users` | ASP.NET Core | PostgreSQL | `Id`, `Name`, `Email`, `UserName`, `Password` |

## Autores

<table>
  <tr>
    <td align="center">
      <a href="https://github.com/JoaohCalza">
        <img src="https://github.com/JoaohCalza.png" width="90" alt="João Henrique Calza"><br>
        <sub><b>João Henrique Calza</b></sub>
      </a>
    </td>
    <td align="center">
      <a href="https://github.com/MuriloBadim">
        <img src="https://github.com/MuriloBadim.png" width="90" alt="Murilo Tonello Badim"><br>
        <sub><b>Murilo Tonello Badim</b></sub>
      </a>
    </td>
    <td align="center">
      <a href="https://github.com/ErikDeChavesLavarda">
        <img src="https://github.com/ErikDeChavesLavarda.png" width="90" alt="Erik de Chaves Lavarda"><br>
        <sub><b>Erik de Chaves Lavarda</b></sub>
      </a>
    </td>
  </tr>
</table>
