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
