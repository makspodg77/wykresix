## Wymagania lokalne
* PHP >= 8.2 (z rozszerzeniami `pdo_sqlite`, `sqlite3`, `ctype`, `iconv`)
* Composer
* Symfony CLI (opcjonalnie)

## Uruchomienie lokalnie

1. Zainstaluj zależności PHP:
   ```bash
   composer install
   ```

2. Utwórz tabele w lokalnej bazie SQLite (`var/data_dev.db`):
   ```bash
   php bin/console doctrine:migrations:migrate --no-interaction
   ```

3. Wczytaj dane przykładowe (przedmioty, nauczyciel, 5 uczniów i 2 diagnozy). Ta komenda usuwa wszystkie dane z bazy:
   ```bash
   php bin/console doctrine:fixtures:load --no-interaction
   ```
   Konta: `nauczyciel@example.com` oraz od `uczen1@example.com` do `uczen5@example.com`, hasło: `Przyklad#2026!`

4. Uruchom serwer deweloperski:
   ```bash
   symfony serve
   ```
   *(Alternatywnie bez Symfony CLI: `php -S 127.0.0.1:8000 -t public`)*

5. Otwórz w przeglądarce: `http://127.0.0.1:8000`

## Wysyłka e-maili (reset hasła) lokalnie

Symfony Mailer czyta adres serwera SMTP ze zmiennej `MAILER_DSN` (domyślnie `null://null` w `.env`). Link do resetu hasła jest jednorazowy i wygasa po 1 godzinie.

1. Uruchom lokalny serwer testowy Mailpit (np. `mailpit.exe` na Windows lub `docker compose up -d mailer`).
2. W pliku `.env.local` ustaw adres SMTP:
   ```env
   MAILER_DSN=smtp://127.0.0.1:1025
   ```
3. Otwórz podgląd skrzynki w przeglądarce: `http://127.0.0.1:8025` (w środowisku `dev` wiadomości są wysyłane synchronicznie przez transport `sync`, więc pojawiają się od razu po wysłaniu formularza).

## Stos frontu i biblioteki

* **Front:** Twig, Stimulus i Vanilla JS (aplikacja MPA). Pliki JS ładuje AssetMapper, bez Node i bez bundlera.
* **Wykresy:** [Apache ECharts](https://echarts.apache.org/) 6. Rysuje wykres słupkowy, liniowy i kołowy, pokazuje tooltip i dopasowuje rozmiar do strony. Eksportuje do PNG i SVG. Histogram to wykres słupkowy bez odstępów, z 10 stałymi przedziałami wyniku w procentach (0–10, 10–20, ..., 90–100).
  * Kontroler Stimulus: `assets/controllers/chart_controller.js`.
  * Importuj plik `echarts/dist/echarts.esm.min.mjs`, nie pakiet `echarts`. Wersja ESM pakietu `echarts` z jsDelivr dzieli zrender na moduły z własnymi kopiami klas, a wtedy wykres jest pusty.
* **Pliki po stronie serwera:** [League CSV](https://csv.thephpleague.com/) 9. Czyta pliki CSV i TXT z dowolnym separatorem (`;`, `,`, tabulator).
