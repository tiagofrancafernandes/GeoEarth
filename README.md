# GeoEarth — KML & KMZ Explorer with Mapbox 3D

> 🌐 **Language:** English | [Português (Brasil)](README.pt-br.md)

A web application built with **Laravel**, **Inertia.js**, **Vue 3**, **Tailwind CSS**, and **Mapbox GL JS** for uploading, organizing into folders, and interactively viewing **KML** and **KMZ** files on a Google Earth-style 3D globe.

## Features

- **Google Earth-style 3D Globe (`/`)**
  - 3D globe projection (`projection: 'globe'`) with atmospheric fog (`fog`) and toggleable 3D terrain (`mapbox-dem`).
  - Map style switcher: **Satellite + Streets**, **Satellite**, **Streets**, and **Dark Mode**.
  - **Place Search** powered by the **Mapbox Geocoding v6 API**, featuring autocomplete, marker placement, and smooth camera flight (`flyTo` / `fitBounds`).
  - **Folder & Layer Tree**: check or uncheck entire folders or individual files to show/hide them on the map.
  - **Select to Zoom**: click any KML/KMZ item (or its target button) to automatically fit and zoom the map to its geometry.
  - **Master Toggler Button**: quickly toggle the visibility of all KML/KMZ layers on the map.
  - **Feature Inspector**: click on loaded polygons, lines, or points on the map to view their name, description, and source layer.

- **Folders & KML/KMZ Manager (`/layer-config`)**
  - Create and delete folders with nested subfolder support and custom colors.
  - Multi-file upload (drag-and-drop or file picker) for `.kml` and `.kmz` files with folder assignment, color, description, and initial visibility.
  - **Visibility Toggler** per layer to enable/disable map display.
  - Metadata editing (name, description, folder, and color) and a direct **Zoom on Map** (`/?focus=<id>`) shortcut.

## Tech Stack

- **Backend**: PHP 8.3+, Laravel 13, Inertia Laravel, SQLite (default)
- **Frontend**: Vue 3 (`<script setup>`), Inertia.js, Tailwind CSS v4, Iconify (`iconify-icon`)
- **Maps & Geoprocessing**: `mapbox-gl`, `jszip` (`.kmz` extraction), `@tmcw/togeojson` (KML-to-GeoJSON conversion)

## Setup & Installation

1. **Install dependencies**:
   ```bash
   composer install
   npm install
   ```

2. **Configure environment**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Set your Mapbox API key**:
   Add your public Mapbox token to `.env`:
   ```env
   MAPBOX_API_KEY=pk.your_mapbox_token_here
   ```
   The key is read by `config/services.php` under `services.mapbox.token` and shared with the frontend via `HandleInertiaRequests`.

4. **Run migrations and build assets**:
   ```bash
   php artisan migrate
   npm run build
   ```

5. **Start the development server**:
   ```bash
   composer run dev
   ```
   Or run them separately:
   ```bash
   php artisan serve
   npm run dev
   ```

## Main Routes

- `GET /` — 3D Globe Explorer (supports `?focus={id}` to open and zoom directly to a layer).
- `GET /layer-config` — Folder manager and KML/KMZ upload/listing page.
- `POST /folders`, `PATCH /folders/{folder}`, `DELETE /folders/{folder}` — Folder CRUD.
- `POST /layers`, `PATCH /layers/{layer}`, `PATCH /layers/{layer}/toggle`, `DELETE /layers/{layer}` — Layer upload, update, visibility toggle, and deletion.
- `GET /layers/{layer}/file` — Streams the stored `.kml` or `.kmz` file for browser parsing.

## Tests

Run the automated test suite with:

```bash
php artisan test
```
