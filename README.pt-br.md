# GeoEarth — Explorador KML & KMZ com Mapbox 3D

> 🌐 **Idioma:** Português (Brasil) | [English](README.md)

Aplicação web construída com **Laravel**, **Inertia.js**, **Vue 3**, **Tailwind CSS** e **Mapbox GL JS** para cadastro, organização em pastas e visualização interativa de arquivos **KML** e **KMZ** em um globo 3D estilo Google Earth.

## Funcionalidades

- **Globo 3D estilo Google Earth (`/`)**
  - Projeção em globo 3D (`projection: 'globe'`) com atmosfera (`fog`) e relevo 3D (`mapbox-dem`) alternável.
  - Seletor de estilos de mapa: **Satélite + Ruas**, **Satélite Puro**, **Mapa Urbano** e **Modo Escuro**.
  - **Pesquisa de locais** integrada à API **Mapbox Geocoding v6**, com autocomplete, marcador e voo suave (`flyTo` / `fitBounds`).
  - **Árvore de Pastas e Camadas**: marque ou desmarque pastas inteiras ou arquivos individuais para mostrar/ocultar no mapa.
  - **Seleção com Zoom**: clique em qualquer item KML/KMZ (ou no botão de alvo) para enquadrar automaticamente a geometria no mapa.
  - **Botão Toggler**: alterne rapidamente a exibição de todas as camadas KML/KMZ no mapa.
  - **Inspeção de feições**: clique em polígonos, linhas ou pontos carregados no mapa para visualizar nome, descrição e camada de origem.

- **Gerenciador de Pastas e Arquivos KML/KMZ (`/layer-config`)**
  - Criação e exclusão de pastas com suporte a subpastas e cores personalizadas.
  - Upload múltiplo (arrastar e soltar ou seletor) de arquivos `.kml` e `.kmz` com definição de pasta, cor, descrição e visibilidade inicial.
  - **Botão Toggler** por camada para ativar/desativar a visualização no mapa.
  - Edição de metadados (nome, descrição, pasta e cor) e atalho **Zoom no Mapa** (`/?focus=<id>`).

## Stack Utilizada

- **Backend**: PHP 8.3+, Laravel 13, Inertia Laravel, SQLite (padrão)
- **Frontend**: Vue 3 (`<script setup>`), Inertia.js, Tailwind CSS v4, Iconify (`iconify-icon`)
- **Mapas & Geoprocessamento**: `mapbox-gl`, `jszip` (descompactação de `.kmz`), `@tmcw/togeojson` (conversão KML para GeoJSON)

## Configuração e Instalação

1. **Instale as dependências**:
   ```bash
   composer install
   npm install
   ```

2. **Configure o ambiente**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configure a chave da API do Mapbox**:
   Adicione seu token público do Mapbox no arquivo `.env`:
   ```env
   MAPBOX_API_KEY=pk.seu_token_mapbox_aqui
   ```
   A chave é lida por `config/services.php` em `services.mapbox.token` e compartilhada com o frontend via `HandleInertiaRequests`.

4. **Execute as migrations e compile os assets**:
   ```bash
   php artisan migrate
   npm run build
   ```

5. **Inicie o servidor de desenvolvimento**:
   ```bash
   composer run dev
   ```
   Ou separadamente:
   ```bash
   php artisan serve
   npm run dev
   ```

## Principais Rotas

- `GET /` — Explorador Globo 3D (aceita `?focus={id}` para abrir já dando zoom em uma camada).
- `GET /layer-config` — Gerenciador de pastas e upload/listagem de arquivos KML e KMZ.
- `POST /folders`, `PATCH /folders/{folder}`, `DELETE /folders/{folder}` — CRUD de pastas.
- `POST /layers`, `PATCH /layers/{layer}`, `PATCH /layers/{layer}/toggle`, `DELETE /layers/{layer}` — Upload, atualização, toggle de visibilidade e exclusão de camadas.
- `GET /layers/{layer}/file` — Entrega do arquivo `.kml` ou `.kmz` armazenado para leitura no navegador.

## Testes

Execute a suíte de testes automatizados com:

```bash
php artisan test
```
