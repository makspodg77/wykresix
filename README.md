## Wymagania lokalne
* PHP >= 8.2 (z rozszerzeniami `pdo_sqlite`, `sqlite3`, `ctype`, `iconv`)
* Composer
* Symfony CLI (opcjonalnie)

## Uruchomienie lokalnie

1. Zainstaluj zależności PHP:
   ```bash
   composer install
   ```

2. Zainicjuj lokalną bazę SQLite (`var/data_dev.db`):
   ```bash
   php bin/console dbal:run-sql "SELECT 1"
   ```

3. Uruchom serwer deweloperski:
   ```bash
   symfony serve
   ```
   *(Alternatywnie bez Symfony CLI: `php -S 127.0.0.1:8000 -t public`)*

4. Otwórz w przeglądarce: `http://127.0.0.1:8000`

## Stos frontu i biblioteki

* **Front:** Twig, Stimulus i Vanilla JS (aplikacja MPA). Pliki JS ładuje AssetMapper, bez Node i bez bundlera.
* **Wykresy:** [Apache ECharts](https://echarts.apache.org/) 6. Rysuje wykres słupkowy, liniowy i kołowy, pokazuje tooltip i dopasowuje rozmiar do strony. Eksportuje do PNG i SVG. Histogram to wykres słupkowy bez odstępów, z 10 stałymi przedziałami wyniku w procentach (0–10, 10–20, ..., 90–100).
  * Kontroler Stimulus: `assets/controllers/chart_controller.js`.
  * Importuj plik `echarts/dist/echarts.esm.min.mjs`, nie pakiet `echarts`. Wersja ESM pakietu `echarts` z jsDelivr dzieli zrender na moduły z własnymi kopiami klas, a wtedy wykres jest pusty.
* **Pliki po stronie serwera:** [League CSV](https://csv.thephpleague.com/) 9. Czyta pliki CSV i TXT z dowolnym separatorem (`;`, `,`, tabulator).
