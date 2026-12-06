# Nestly – system rezerwacji miejsc hotelowych

Dokumentacja projektu zespołowego, stan na 7 grudnia 2026.

| | |
|--|--|
| Kierownik projektu | Konrad |
| Zespół | Konrad, Maciej, Daniel, Szymon, Piotr, Dominik |
| Technologie | Laravel 13, PHP 8.5, PostgreSQL 18, Blade, Vite, Docker |
| Termin oddania | 21 grudnia 2026 |

---

## 1. O projekcie

Nestly to aplikacja internetowa do wyszukiwania i rezerwowania noclegów. Działa podobnie do serwisów, które większość z nas zna z wyjazdów: gość szuka obiektu w wybranym terminie, sprawdza zdjęcia, opinie i cenę, rezerwuje pokój i płaci. Po drugiej stronie gospodarz dodaje swoje obiekty, odpowiada na wiadomości, pilnuje płatności i zarządza pracownikami. Nad całością czuwa administrator, który moderuje oferty, opinie i zgłoszenia.

Nazwa i wygląd pochodzą z makiety Nestly przygotowanej w Figmie. Projekt powstał na bazie wcześniejszej wersji systemu rezerwacji. Logika (rezerwacje, dostępność pokoi, płatności, uprawnienia, czat, powiadomienia) przechodzi do nowego repozytorium prawie bez zmian. Ten etap skupia się przede wszystkim na nowym interfejsie, przygotowanym w Figmie, i na funkcjach, które dochodzą razem z makietą.

Z makiety świadomie pomijamy moduł „AI Vibe” (wyszukiwanie noclegu po opisie nastroju). Wymagałby zewnętrznej usługi AI i nie mieści się w czasie projektu.

---

## 2. Kto za co odpowiada

Pełny harmonogram jest w pliku `docs/harmonogram/harmonogram-aktualny.gan` (GanttProject).

Kod bazowy (rezerwacje, hotele i pokoje, płatności, uprawnienia, czat, opinie, powiadomienia, API) pochodzi z wcześniejszej wersji systemu, której autorami są Konrad Dryło, Maciej Bigos i Daniel Kudła. W historii repozytorium jest on wgrany jednym commitem z takim opisem.

Nową pracę, czyli interfejs według makiety Nestly, nowe moduły, testy i dokumentację, podzieliliśmy na wszystkie sześć osób po równo:

| Osoba | Zadań | Godzin |
|--|--|--|
| Konrad | 10 | 34 |
| Maciej | 7 | 28 |
| Daniel | 8 | 30 |
| Szymon | 8 | 31 |
| Piotr | 7 | 30 |
| Dominik | 7 | 33 |

Konrad ma kilka zadań więcej, bo jako kierownik dodatkowo scala zmiany i przygotowuje pokazy. Każde zadanie to osobna gałąź i pull request, więc w historii repozytorium widać, kto co zrobił.

**Konrad, kierownik projektu.** Ustala zakres i pilnuje terminów. Przygotował repozytorium i środowisko Docker, przenosi style z makiety do aplikacji i robi nowy układ strony z nagłówkiem. Odpowiada za logowanie i rejestrację, niezapłacone rezerwacje, ustawienia platformy i weryfikację dwuetapową. Przegląda i scala zmiany całego zespołu.

**Maciej.** Wspólne komponenty interfejsu (przyciski, karty, pola formularzy, okna modalne), „Moje rezerwacje”, wiadomości, zgłoszenia, panel administratora (przegląd i moderacja ofert) oraz responsywność na telefonach i tabletach.

**Daniel.** Ikony i komunikaty, wyszukiwarka i filtry na stronie głównej, strona „Zostań gospodarzem”, druga połowa kreatora oferty, profil pracownika, użytkownicy w panelu administratora oraz testy automatyczne rezerwacji.

**Szymon.** Typy obiektów w bazie, lista ofert z mapą, statystyki „Moje obiekty”, powiadomienia w nagłówku, raporty z eksportem CSV, ustawienia płatności oraz testy ręczne.

**Piotr.** Układ panelu gospodarza, szczegóły oferty (galeria, opis, udogodnienia, opinie), pierwsza połowa kreatora oferty, zespół, role i uprawnienia oraz testy bezpieczeństwa.

**Dominik.** Dane demonstracyjne, kalendarz dostępności i panel rezerwacji na stronie oferty, prośby o rezerwację, rezerwacje gości w panelu, dziennik zdarzeń, ustawienia powiadomień i sesji oraz dokumentacja ze zrzutami ekranu.

---

## 3. Co potrafi aplikacja

Każda funkcja ma status: **działa** (jest w kodzie i można ją pokazać) albo **w realizacji** (zaplanowana w harmonogramie). Statusy aktualizujemy przy każdym kamieniu milowym.

### Gość

| Funkcja | Status |
|--|--|
| Wyszukiwanie obiektów po mieście, terminie i liczbie gości | działa, nowy wygląd w realizacji |
| Sortowanie i filtrowanie listy, mapa z pinezkami | działa, mapa obok listy w realizacji |
| Strona obiektu: zdjęcia, opis, udogodnienia, opinie | działa, nowy wygląd w realizacji |
| Kalendarz dostępności i panel rezerwacji z ceną | w realizacji |
| Rezerwacja pokoju z płatnymi dodatkami | działa |
| Płatność (symulacja), anulowanie rezerwacji | działa |
| Opinia po pobycie, zgłaszanie obraźliwych opinii | działa |
| Czat z gospodarzem | działa |
| Powiadomienia w aplikacji i Web Push | działa |

### Gospodarz i pracownicy

| Funkcja | Status |
|--|--|
| Dodawanie i edycja obiektów oraz pokoi, mapa lokalizacji | działa |
| Kreator oferty w 6 krokach, typy obiektów | w realizacji |
| Zdjęcia obiektów i pokoi | działa |
| Rezerwacje gości: podgląd i anulowanie | działa |
| Prośby o rezerwację z akceptacją i odrzuceniem | w realizacji |
| Statystyki, przychody, dzisiejsze zameldowania | w realizacji |
| Niezapłacone rezerwacje: automatyczna kara i blokada konta | działa |
| Przypomnienia o płatności i kara za opóźnienie | w realizacji |
| Pracownicy z uprawnieniami do wybranych części panelu | działa |
| Własne role i tytuły pracowników | w realizacji |
| Raporty przychodów i obłożenia, eksport CSV | w realizacji |

### Administrator

| Funkcja | Status |
|--|--|
| Zarządzanie użytkownikami i obiektami | działa |
| Moderacja opinii i obsługa zgłoszeń | działa |
| Słownik udogodnień | działa |
| Moderacja ofert przed publikacją | w realizacji |
| Dziennik zdarzeń | w realizacji |
| Ustawienia platformy (prowizja, dane serwisu) | w realizacji |

### Konto użytkownika

| Funkcja | Status |
|--|--|
| Edycja profilu, zmiana hasła, usunięcie konta | działa |
| Weryfikacja dwuetapowa, aktywne sesje, ustawienia powiadomień | w realizacji |
| Metody płatności i wypłaty (symulacja) | w realizacji |

---

## 4. Role w systemie

Każdy użytkownik ma jedną rolę główną:

| Rola | Co może |
|--|--|
| Administrator | wszystko, w tym panel administratora i słownik udogodnień |
| Właściciel (gospodarz) | zarządza swoimi obiektami, pokojami, rezerwacjami i pracownikami |
| Pracownik | pracuje w hotelu, do którego go przypisano, tylko w zakresie nadanych uprawnień (obiekt, pokoje, rezerwacje, pracownicy, zdjęcia, czat) |
| Klient | rezerwuje, płaci, pisze opinie i wiadomości |
| Zablokowany | nie może się zalogować |

Zgodnie z makietą to samo konto może przełączać się między trybem „Podróżuj” (gość) a „Zarządzaj” (gospodarz). Przełącznik jest w nagłówku i pojawia się tylko u osób, które mają dostęp do panelu.

---

## 5. Uruchomienie projektu

Potrzebujesz Dockera Desktop, Gita i, na Windowsie, WSL z Ubuntu. Projekt klonuj do katalogu w WSL (np. `~/projekty`), a nie na dysk C, bo inaczej działa bardzo wolno.

```bash
git clone https://github.com/konraddr/Nestly_hotel.git
cd Nestly_hotel
docker compose up -d --build
```

Pierwsze uruchomienie trwa 5–10 minut. Docker sam tworzy plik `.env`, instaluje zależności, zakłada bazę, wypełnia ją danymi testowymi i buduje front. Kolejne uruchomienia (`docker compose up -d`) zajmują kilkadziesiąt sekund.

| Co | Gdzie |
|--|--|
| Aplikacja | http://localhost |
| pgAdmin | http://localhost:5050 (`admin@local.dev` / `admin`) |

Przydatne polecenia:

```bash
docker compose down                                  # zatrzymanie
docker compose logs -f init                          # co się dzieje przy starcie
docker compose exec laravel.test php artisan test    # testy
docker compose exec laravel.test npm run build       # przebudowa stylów i skryptów
```

Gdy coś się popsuło i chcesz zacząć od zera:

```bash
docker compose down -v
rm -rf vendor node_modules public/build .env storage/.docker-initialized
docker compose up -d --build
```

Jeśli port 80 jest zajęty, dopisz w `.env` linię `APP_PORT=8080` i wejdź na http://localhost:8080.

---

## 6. Konta testowe

Wszystkie mają hasło `password`.

| E-mail | Rola |
|--|--|
| `test@example.com` | administrator |
| `owner@demo.pl` | właściciel hoteli |
| `worker@demo.pl` | pracownik hotelu |
| `client@demo.pl` | klient z rezerwacjami |
| `client2@demo.pl` | klient z opiniami |
| `client3@demo.pl` | klient bez historii |

---

## 7. Jak zbudowana jest aplikacja

Projekt to klasyczna aplikacja Laravel renderowana po stronie serwera. Ścieżka zapytania wygląda tak:

```
przeglądarka → trasa (routes/) → kontroler → walidacja (Form Request)
            → serwis z logiką → model Eloquent → PostgreSQL
            → widok Blade → przeglądarka
```

Najważniejsze katalogi:

| Katalog | Co w nim jest |
|--|--|
| `app/Http/Controllers` | kontrolery, po jednym na obszar (hotele, pokoje, rezerwacje, czat, admin…) |
| `app/Services` | logika biznesowa, np. `BookingService`, `HotelAvailabilityService`, `BookingPenaltyService` |
| `app/Models` | modele bazy danych |
| `app/Enums` | stałe zbiory wartości: role, statusy rezerwacji, płatności, zgłoszeń |
| `app/Policies`, `app/Http/Middleware` | kto ma do czego dostęp |
| `resources/views` | widoki Blade: `layouts/` (szkielety stron), `components/` (wspólne klocki), reszta według modułów |
| `resources/css`, `resources/js` | style z makiety i skrypty, budowane przez Vite |
| `design/makieta` | klikalny prototyp makiety Nestly, tylko jako wzór wyglądu |
| `design/ekrany` | zrzuty wszystkich ekranów makiety (PNG) |
| `database/migrations`, `database/seeders` | struktura bazy i dane testowe |
| `docker/` | obraz PHP i skrypt startowy |

Kilka rozwiązań, o które pytają najczęściej:

- **Dostępność pokoi.** Pokój ma liczbę egzemplarzy. Przy wyszukiwaniu i rezerwacji liczymy, ile rezerwacji nachodzi na wybrany termin, i pokazujemy tylko pokoje, w których coś zostało.
- **Ceny udogodnień.** Hotel ustala domyślne ceny dodatków, a pokój je dziedziczy i może nadpisać. W chwili rezerwacji cena się „zamraża”, więc późniejsza zmiana cennika nie zmienia już opłaconych rezerwacji.
- **Kara za brak wpłaty.** Co jakiś czas uruchamia się zadanie w tle (kontener `scheduler`). Nieopłacone na czas rezerwacje są anulowane, a konto klienta blokowane.
- **Czat.** Wiadomości są w bazie, a przeglądarka co jakiś czas sprawdza, czy przyszło coś nowego.
- **Zdjęcia.** Pliki dostają losowe nazwy (UUID), dzięki czemu nie da się zgadnąć adresu cudzego zdjęcia ani nadpisać pliku.

---

## 8. Jak pracujemy w zespole

Gałąź `main` zawsze ma działać. Nikt nie wypycha zmian bezpośrednio do `main`, każda zmiana przechodzi przez pull request.

1. Przed rozpoczęciem zadania: `git checkout main && git pull`.
2. Nowa gałąź nazwana od zadania, np. `git checkout -b T17-wyszukiwarka`.
3. Małe commity z opisem po polsku, co się zmieniło.
4. `git push -u origin T17-wyszukiwarka`, a potem na GitHubie *Compare & pull request*.
5. Konrad (albo inna osoba z zespołu) przegląda zmiany i scala je do `main`.

Każde zadanie z harmonogramu ma swój issue w zakładce *Projects* na GitHubie. Po scaleniu pull requestu zamykamy issue.

Zasady dla widoków: korzystamy z gotowych komponentów z `resources/views/components` i klas CSS przeniesionych z makiety. Nie dopisujemy kolorów ani stylów bezpośrednio w widokach. Jeśli czegoś brakuje, dodajemy to do komponentu, żeby wszyscy mogli z tego skorzystać.

---

## 9. Harmonogram w skrócie

| Termin | Etap | Wynik |
|--|--|--|
| 24.11–25.11 | Analiza i wymagania | wymagania, przypadki użycia, historyjki użytkownika |
| 26.11–27.11 | Projekt rozwiązania i makiety Figma | repozytorium i Docker, schemat bazy, makiety, prototyp |
| 30.11–04.12 | Rdzeń systemu (backend) | hotele, rezerwacje, płatności, uprawnienia, czat, opinie, API |
| 07.12 | Fundament interfejsu według makiety | style makiety, układ strony, komponenty |
| 08.12 | Widoki gościa | strona główna, oferta, rezerwacje, logowanie; **pokaz dla prowadzącego** |
| 09.12–11.12 | Panel gospodarza | kreator oferty, statystyki, prośby o rezerwację, wiadomości |
| 14.12–16.12 | Raporty, zespół, administrator, ustawienia | raporty CSV, role, dziennik zdarzeń, 2FA |
| 16.12–17.12 | Testy | responsywność, testy automatyczne i ręczne |
| 17.12–21.12 | Dokumentacja i oddanie | dokumentacja, prezentacja, wersja v1.0 |

**Legenda harmonogramu** (plik `docs/harmonogram/harmonogram-podglad.png` i pliki `.gan`):

| Oznaczenie | Znaczenie |
|--|--|
| czerwony | Konrad |
| niebieski | Maciej |
| zielony | Daniel |
| pomarańczowy | Szymon |
| fioletowy | Piotr |
| turkusowy | Dominik |
| szary pasek (w GanttProject) / pasek z kilku kolorów (na obrazku) | zadanie wspólne kilku osób |
| liczba na pasku, np. `4h` | szacowany czas pracy w godzinach |
| czarny romb | kamień milowy (M0–M5) |
| czarny pasek etapu / szary wiersz z nazwą | etap projektu i suma jego godzin |
| jasnoczerwona kolumna | 08.12 – pokaz dla prowadzącego |
| jasnoszare kolumny | weekendy, bez zadań |

---

## 10. Co dalej

Rzeczy, które nie zmieszczą się w tym semestrze, ale mają sens w kolejnej wersji:

- prawdziwa bramka płatności (np. Przelewy24) zamiast symulacji,
- moduł „AI Vibe”, czyli wyszukiwanie noclegu po opisie,
- czat w czasie rzeczywistym (WebSockets) zamiast okresowego sprawdzania,
- wyszukiwanie po odległości od punktu na mapie,
- rozbudowa REST API o hotele i rezerwacje, np. pod aplikację mobilną.
