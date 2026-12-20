# AutoSerwis Kowalski

Projekt edukacyjny strony warsztatu samochodowego. Zawiera publiczną stronę, zapis online na naprawę, rejestrację i logowanie, panel klienta oraz panel administratora.

## Technologie

- PHP 8.2 (XAMPP)
- MySQL / MariaDB, PDO (prepared statements)
- HTML5, CSS3, JavaScript bez zewnętrznych bibliotek
- Apache 2.4 (`.htaccess`)

## Co zostało zrealizowane

### Część publiczna

- Strony: główna, oferta (zakładki), cennik, galeria, kontakt, kalkulator.
- Formularz zapisu na `kontakt.php`: walidacja po stronie klienta i serwera, token CSRF, zapis do bazy, powiązanie z kontem, jeśli użytkownik jest zalogowany. Po wysłaniu — PRG (Post/Redirect/Get) i komunikat flash.
- Kalkulator kosztów: 4 rodzaje usług, obliczenie według ceny za godzinę i liczby godzin. Działa w JavaScript, a bez JS — przez POST do PHP.
- Galeria: 9 zdjęć, filtr kategorii, lightbox, nawigacja klawiaturą i gestami.
- Responsywne menu, atrybuty ARIA, skip-link, obsługa `prefers-reduced-motion`.

### Konta użytkowników

- Rejestracja (`register.php`) — tworzone konto z rolą `client`.
- Logowanie (`login.php`), wylogowanie (`logout.php`, tylko POST + CSRF).
- Hasła przechowywane wyłącznie jako hash `password_hash()` (bcrypt).
- Panel klienta (`panel.php`): dane użytkownika, rola i lista własnych zgłoszeń ze statusami.

### Panel administratora (`admin.php`, rola `admin`)

- Podsumowanie: wszystkie zgłoszenia, nowe, w trakcie, zakończone, liczba użytkowników.
- Zgłoszenia: lista z paginacją (10 na stronę), wyszukiwanie po imieniu, e-mailu, telefonie, opisie i loginie, filtr po statusie, dodawanie, edycja, usuwanie z potwierdzeniem.
- Statusy zgłoszeń: `new`, `in_progress`, `done`, `cancelled`.
- Użytkownicy: lista z wyszukiwaniem po nazwie/e-mailu i filtrem po roli, liczba zgłoszeń każdego konta, dodawanie, edycja (nazwa, e-mail, rola, opcjonalna zmiana hasła), usuwanie z potwierdzeniem.
- Ochrona przed zablokowaniem: nie można usunąć ani odebrać roli sobie, nie można usunąć ani odebrać roli ostatniemu administratorowi.
- Po usunięciu użytkownika jego zgłoszenia zostają jako zgłoszenia gościa (`ON DELETE SET NULL`).
- Błędy walidacji są wyświetlane przy polach; po błędzie wprowadzone dane są zachowywane, hasła — nie.

## Role

| Możliwość | Gość | Klient | Administrator |
|---|---|---|---|
| Strony publiczne, kalkulator, galeria | tak | tak | tak |
| Formularz zapisu | tak (gość) | tak (do własnego zgłoszenia) | tak |
| Panel klienta | nie | tak | tak |
| Panel administratora i zarządzanie zgłoszeniami | nie | nie | tak |
| Zarządzanie użytkownikami | nie | nie | tak |

## Struktura projektu

```
warsztat/
├── public/                 # katalog publiczny (web-root)
│   ├── index.php, oferta.php, cennik.php, galeria.php,
│   │   kontakt.php, kalkulator.php
│   ├── login.php, register.php, logout.php, panel.php
│   ├── admin.php           # panel administratora
│   ├── style.css
│   ├── assets/             # css, js, images
│   └── .htaccess           # nagłówki, cache, kompresja, zakazy
├── src/
│   ├── config.php          # wczytywanie .env, APP_ENV
│   ├── db.php              # połączenie PDO
│   ├── security.php        # sesja, CSRF, flash, escapowanie
│   ├── auth.php            # logowanie, role, kontrola dostępu
│   ├── users.php           # zarządzanie użytkownikami
│   ├── appointments.php    # CRUD i walidacja zgłoszeń
│   ├── header.php, footer.php
│   └── .htaccess
├── database/               # schemat SQL, widoki, skrypty, backup.ps1
├── data/                   # pomocnicze pliki JSONL (w .gitignore)
├── backups/                # kopie zapasowe bazy (w .gitignore)
├── .env.example
├── .htaccess               # ochrona przy publikacji z katalogu głównego projektu
└── README.md
```

## Uruchomienie w XAMPP

1. Skopiuj projekt do `C:\xampp\htdocs\warsztat`.
2. Uruchom Apache i MySQL.
3. Zaimportuj schemat: `C:\xampp\mysql\bin\mysql.exe -u root < database\warsztat.sql`.
4. Skopiuj `.env.example` do `.env` i podaj dane połączenia (`DB_*`, w razie potrzeby `BACKUP_*`).
5. Otwórz `http://localhost/warsztat/public/`.

Strony logowania: `login.php` (logowanie), `register.php` (rejestracja). Administrator po zalogowaniu trafia do `admin.php`.

## Baza danych

- `users`: id, username, email, password_hash, role (`client`/`admin`), created_at. Unikalne username i email.
- `appointments`: id, user_id (NULL dla gościa), name, email, phone, visit_date, description, status, created_at. Klucz obcy `user_id → users.id` z `ON DELETE SET NULL`.
- Widoki: `v_appointment_details`, `v_user_appointment_stats`, `v_appointment_status_summary`, `v_upcoming_appointments`.
- Pliki SQL: `warsztat.sql` (schemat i widoki), `relations.sql`, `views.sql`, `optimize.sql`, `queries.sql`, `search_group.sql`.
- Szablony użytkowników MySQL z minimalnymi uprawnieniami: `create_app_user.sql.example` (aplikacja), `create_backup_user.sql.example` (kopie zapasowe).

## Kopie zapasowe

Skrypt `database/backup.ps1` wykonuje zrzut przez `mysqldump` z użytkownika `BACKUP_USER` z `.env`, zapisuje plik w `backups/`, liczy SHA-256 i usuwa stare kopie (domyślnie przechowuje 7).

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File database\backup.ps1
powershell -NoProfile -ExecutionPolicy Bypass -File database\backup.ps1 -Keep 14 -OutputDir "D:\backups\warsztat"
```

## Bezpieczeństwo

- Wszystkie zapytania do bazy przez PDO prepared statements; `PDO::ATTR_EMULATE_PREPARES = false`.
- Sprawdzanie ról odbywa się po stronie serwera (`requireLogin`, `requireAdmin`); przy każdym żądaniu rola i nazwa są ponownie odczytywane z bazy.
- Wszystkie formularze POST są chronione tokenem CSRF; przy logowaniu i wylogowaniu identyfikator sesji jest zmieniany.
- Ciasteczko sesji: `HttpOnly`, `SameSite=Lax`, `use_only_cookies`, `use_strict_mode`.
- Dane wyświetlane są escapowane przez `e()` (`htmlspecialchars`).
- `.htaccess`: zakaz listowania katalogów, zakaz plików ukrytych i plików `sql|log|jsonl|ini|bak|ps1|md|example|sha256`, nagłówki `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, kompresja `mod_deflate`, cache `mod_expires` dla plików statycznych.
- W `production` (`APP_ENV=production`) błędy PHP nie są wyświetlane na stronie, tylko zapisywane w logu.
- `.env` nie jest w repozytorium (`.gitignore`).
