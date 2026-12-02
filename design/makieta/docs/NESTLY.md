# nestly – opis projektu (kontekst dla LLM)

> Ten dokument opisuje aktualny stan aplikacji. Wklej go jako kontekst do innego modelu
> razem z poleceniem, co ma zmienić. Wszystkie nazwy plików, typów i tras są prawdziwe.

## 1. Czym jest aplikacja

**nestly** to marketplace noclegów (w stylu Airbnb/Booking). Ma jasny, „SaaS-owy” wygląd
z koralowym akcentem, a cały interfejs jest po polsku. Jedno konto może działać w dwóch trybach:

- **Podróżuj (Gość):** wyszukiwanie noclegów na mapie i liście, rezerwacje, wiadomości do gospodarzy.
- **Zarządzaj (Gospodarz):** obiekty, rezerwacje gości, płatności, raporty i zgłoszenia, zespół i role
  oraz panel Super Admina.

**To demo działające w przeglądarce.** Nie ma backendu, API ani prawdziwego logowania. Dane
przykładowe (seed) leżą w kodzie, a cały stan jest zapisywany w `localStorage` pod kluczem
`nestly-state-v1`. Płatności, powiadomienia e-mail/SMS i odpowiedzi rozmówców są symulowane.
Działają tylko powiadomienia Web Push przeglądarki (przez Notification API), jeśli użytkownik się zgodzi.

## 2. Stos technologiczny

- React 19, TypeScript 5.7, Vite 8
- Tailwind CSS v4 (`@tailwindcss/vite`). Większość stylów to jednak własne klasy CSS
  w `src/index.css` i `src/panels.css`.
- Brak zewnętrznych bibliotek UI, routera i stanu. Ikony są własnymi komponentami SVG w `src/icons.tsx`.
- Formatowanie: `oxfmt`. Toolchain (`.mise.toml`): Node 22, pnpm 10.
- Skrypty: `pnpm dev`, `pnpm build`, `pnpm preview`, `pnpm format`.

## 3. Struktura plików

```
src/
  main.tsx            – punkt wejścia, montuje <App/>, importuje index.css
  App.tsx             – StoreProvider, wybór widoku według trasy, strażnicy dostępu, banery, toasty
  router.ts           – własny router oparty na hash (#/...), typ Route, navigate(), useRoute()
  store.tsx           – globalny stan (React Context) + persystencja w localStorage + uprawnienia
  data.ts             – typy domenowe (Listing, Booking, Conversation, Ticket…) i dane seed
  team.ts             – uprawnienia, role, pracownicy, użytkownicy platformy, ustawienia platformy, audyt
  icons.tsx           – zestaw ikon SVG (<Icon name="..."/>)
  index.css, panels.css – style globalne i paneli
  components/
    Header.tsx        – logo, przełącznik trybów, CTA, dzwonek powiadomień, menu profilu
    ui.tsx            – wspólne komponenty (AccountShell, NoAccess, RoleBadge…) i logika trybów
  views/
    Explore.tsx       – strona główna: wyszukiwarka, filtry, AI Vibe, sortowanie, lista + mapa
    ListingDetail.tsx – szczegóły oferty, galeria, kalendarz, rezerwacja i płatność, czat z gospodarzem
    Trips.tsx         – „Moje rezerwacje” gościa: anulowanie, opłacanie, opinie
    BecomeHost.tsx    – landing „Zostań gospodarzem” z wyborem typu obiektu
    AddProperty.tsx   – 6-krokowy kreator dodawania i edycji oferty
    HostDashboard.tsx – „Moje obiekty”: statystyki, przychody, prośby o rezerwację, zameldowania
    Inbox.tsx         – wiadomości (lista rozmów zależna od trybu)
    Reports.tsx       – system zgłoszeń i raporty (przychody, obłożenie, eksport CSV, druk)
    Unpaid.tsx        – niezapłacone rezerwacje: przypomnienia, kary za opóźnienie, anulowanie
    Team.tsx          – zespół: pracownicy, role i uprawnienia, biblioteka tytułów, zaproszenia
    StaffProfile.tsx  – profil pracownika: rola, tytuł, przypisane obiekty, notatki, aktywność
    Admin.tsx         – panel Super Admina: przegląd, moderacja ofert, użytkownicy, zespół, dziennik, ustawienia
    Settings.tsx      – ustawienia konta: profil, hasło, 2FA, sesje, powiadomienia, płatności, wypłaty, reset demo
```


## 4. Routing (hash)

`router.ts` czyta `window.location.hash`. Przejścia robi się przez `navigate("ścieżka")`.

| Hash | Widok | Wymagane uprawnienie (dowolne z listy) |
|---|---|---|
| `#/` | Explore | – |
| `#/listing/:id` | ListingDetail | – |
| `#/trips` | Trips | – |
| `#/become-host` | BecomeHost | – |
| `#/add-property` / `#/add-property/:kind` / `#/add-property/:id` | AddProperty (nowa oferta / z typem `hotel`, `dom`, `apartament`, `pokoj` / edycja) | `listings.edit` |
| `#/host` | HostDashboard | `listings.view` |
| `#/inbox/:id?` | Inbox | `inbox.reply` |
| `#/reports` | Reports | `reports.view` lub `tickets.manage` |
| `#/unpaid` | Unpaid | `payments.manage` |
| `#/team/:tab?` | Team | `staff.view` |
| `#/staff/:id` | StaffProfile | `staff.view` |
| `#/admin/:tab?` | Admin (zakładki: overview, moderation, users, staff, audit, platform) | `platform.admin` lub `moderation.manage` |
| `#/settings/:section?` | Settings | – |

Mapa tras do uprawnień znajduje się w `team.ts` → `roleRoute`. Gdy użytkownik nie ma
uprawnienia, zobaczy ekran `NoAccess` z nazwą brakującego uprawnienia.

## 5. Stan globalny (`store.tsx`)

`StoreProvider` trzyma jeden obiekt `State`, a `useStore()` go udostępnia. Każda zmiana stanu
od razu zapisuje się w `localStorage`. Przy starcie aplikacja łączy dane seed z zapisanym stanem.

Pola stanu: `listings`, `bookings` (`side: "guest" | "host"`), `conversations`, `tickets`,
`notifications`, `settings`, `saved` (ulubione), `search`, `roles`, `staff`, `titles`,
`currentStaffId` (kim „jestem”), `audit`, `platform`, `platformUsers`,
`mode: "guest" | "host"` oraz `hostAccount: boolean`.

Wartości pochodne i akcje:
- `update(fn)` – niemutowalna aktualizacja stanu, `toast(text, tone)`, `notify(...)` (powiadomienie
  w aplikacji i opcjonalnie Web Push), `log(action, target)` (wpis w dzienniku zdarzeń).
- `sendMessage` dodaje wiadomość, a po ok. 2,2 s pojawia się symulowana odpowiedź.
  `openConversation` tworzy rozmowę albo zwraca istniejącą.
- `actor` / `actorRole` to aktualny pracownik i jego rola. `isImpersonating` jest prawdą, gdy aktor
  nie jest właścicielem konta.
- `can(p)` / `canAny([...])` zwracają prawdę tylko wtedy, gdy `hostAccount`, aktor jest `active`
  i jego rola ma dane uprawnienie.
- `scopedListingIds` to obiekty widoczne dla pracownika. Jeśli `staff.properties` jest puste,
  pracownik widzi wszystkie obiekty `ownedByMe`.
- `hasHosting = hostAccount && (ma własne obiekty || aktor nie jest właścicielem || rola ma platform.admin)`.
- `reset()` przywraca dane demonstracyjne.

## 6. Role, uprawnienia i tytuły (`team.ts`)

**Uprawnienia** (15, w grupach): Rezerwacje (`bookings.view`, `bookings.manage`, `payments.manage`),
Obiekty (`listings.view`, `listings.edit`, `listings.publish`), Komunikacja (`inbox.reply`,
`tickets.manage`), Raporty (`reports.view`, `reports.export`), Zespół (`staff.view`, `staff.manage`,
`roles.manage`), Platforma (`moderation.manage`, `platform.admin`).

**Role** to nazwany zestaw uprawnień z kolorem i opisem. Role seed: Super Admin (systemowa,
wszystkie uprawnienia), Menedżer obiektów, Recepcja, Księgowość, Housekeeping, Moderator platformy.
W zakładce Zespół można tworzyć nowe role i edytować ich uprawnienia.

**Tytuł** jest osobny od roli. To wolny, edytowalny tekst w profilu (np. „Kierownik recepcji”)
i **nie nadaje żadnych uprawnień**. Tytuły można wybrać z biblioteki (`titles`), którą da się edytować.

**Pracownik** (`StaffMember`) ma rolę (`roleId`), tytuł, przypisane obiekty, status
(`active` / `invited` / `suspended`), języki i notatkę. Właściciel ma `owner: true`.

**Podgląd jako pracownik:** w menu profilu można przełączyć się na dowolnego aktywnego pracownika.
Wtedy u góry pojawia się baner „Podgląd jako …” z przyciskiem „Wróć do konta właściciela”,
a menu i dostęp odpowiadają uprawnieniom jego roli.

## 7. Tryby Podróżuj / Zarządzaj i onboarding gospodarza

Logika jest w `components/ui.tsx` (`modeFor`, `useMode`, `hostOnlyRoutes`), `Header.tsx` i `App.tsx`.

1. **Tryb wynika z trasy.** Trasy gospodarza (`host`, `add-property`, `unpaid`, `reports`, `team`,
   `staff`, `admin`) zawsze oznaczają tryb `host`. Trasy gościa (`explore`, `listing`, `trips`,
   `become-host`) zawsze oznaczają tryb `guest`. Ekrany wspólne (`inbox`, `settings`) używają ostatnio
   zapamiętanego `mode`. `App.tsx` zapisuje efektywny tryb w stanie.
2. **Przełącznik „Podróżuj / Zarządzaj”** w nagłówku jest widoczny tylko przy `hasHosting`.
   Przejście do trybu Zarządzaj otwiera pierwszy dozwolony ekran zarządzania (`hostHome`),
   a przejście do trybu Podróżuj otwiera `#/`.
3. **Bez `hasHosting`** nagłówek pokazuje przycisk **„Zostań gospodarzem”**, który prowadzi do
   `#/become-host`. Wejście na dowolną trasę gospodarza też pokazuje `BecomeHost`, z jednym wyjątkiem:
   kreator `add-property` bez `id` jest dozwolony jako onboarding.
4. **BecomeHost** pokazuje hero z prowizją platformy i przykładowym zarobkiem, 4 kafle typów
   (Hotel lub pensjonat, Dom lub willa, Apartament, Pokój), które prowadzą do
   `#/add-property/{hotel|dom|apartament|pokoj}`, oraz 4 kroki procesu.
5. **Kreator AddProperty** ma 6 kroków: Typ obiektu, Lokalizacja i układ, Udogodnienia, Zdjęcia,
   Opis i cena, Podsumowanie. Typ jest wstępnie wybrany na podstawie sluga. Ofertę można zapisać jako
   szkic (wymagana tylko nazwa) albo opublikować (wymagane są wszystkie kroki). Gdy
   `platform.reviewNewListings` jest włączone, nowa oferta dostaje status `review` i czeka na moderację
   w panelu Admina.
6. **Zapis pierwszej oferty** ustawia `hostAccount: true` i `mode: "host"`. Pojawia się toast
   „Witamy wśród gospodarzy! Przełącznik „Zarządzaj” jest już dostępny.”
7. **Symulacja nowego podróżnego:** w menu profilu opcja nowego gościa ustawia `hostAccount: false`.
   Konto nie ma wtedy żadnych uprawnień, a przełącznik trybów znika.
8. **Menu profilu i skrzynka zależą od trybu.**
   - Menu gościa: Odkrywaj, Moje rezerwacje, Wiadomości, Ustawienia.
   - Menu gospodarza: Moje obiekty, Dodaj obiekt, Wiadomości od gości, Zgłoszenia i raporty,
     Niezapłacone, Zespół i role, Panel Super Admina, Ustawienia. Pozycje są filtrowane według uprawnień.
   - W trybie gościa skrzynka pokazuje rozmowy z rolą „Gospodarz”, w trybie gospodarza z rolą „Gość”.
     Rozmowy „Wsparcie” są widoczne w obu trybach.

## 8. Najważniejsze funkcje widoków

- **Explore:** wyszukiwarka (miejsce, daty, goście), filtry (cena, udogodnienia, typ), „Szukaj po
  klimacie – AI Vibe” (Spokój, Romantycznie, Miejski puls, Dla rodzin, Praca zdalna; włączane
  przez `platform.aiVibe`) i sortowanie (Polecane, cena rosnąco/malejąco, ocena). Lista kart z galerią
  stoi obok mapy z pinezkami cen. Pozycje na mapie to względne `x`/`y`, a nie prawdziwa mapa.
  Na mobile można przełączać listę i mapę. Oferty można dodawać do ulubionych.
- **ListingDetail:** galeria, opis, udogodnienia, polityka anulowania, rezerwacja z podsumowaniem
  kosztów (opłata serwisowa `platform.guestFee`), modal „Potwierdź i zapłać” i czat z gospodarzem.
- **Trips:** nadchodzące i minione rezerwacje, anulowanie, opłacanie i wystawianie opinii.
- **HostDashboard:** KPI (przychody, obłożenie, wyświetlenia), prośby o rezerwację (akceptacja
  lub odrzucenie), najbliższe zameldowania oraz lista obiektów z akcjami edycji, wstrzymania i usunięcia.
- **Unpaid:** zaległe płatności, przypomnienia, naliczanie kar i anulowanie nieopłaconych rezerwacji.
- **Reports:** zgłoszenia ze statusami Otwarte / W toku / Rozwiązane, priorytetem, kategorią i wątkiem
  odpowiedzi, a także raporty przychodów i obłożenia według obiektu, eksport CSV i druk.
- **Team / StaffProfile:** zapraszanie pracowników, nadawanie ról i tytułów, przypisywanie obiektów,
  zawieszanie, edytor uprawnień ról i biblioteka tytułów.
- **Admin (Super Admin):** przegląd platformy, moderacja ofert (zatwierdź lub odrzuć z powodem),
  użytkownicy (weryfikacja, blokada, odblokowanie), zespół, dziennik zdarzeń oraz ustawienia platformy
  (prowizja, opłata gościa, cena minimalna, moderacja nowych ofert, AI Vibe, tryb serwisowy z banerem).
- **Settings:** profil, hasło, 2FA, sesje, język i waluta, kanały powiadomień, metody płatności,
  wypłaty (IBAN, harmonogram), reset danych demo.

## 9. Konwencje przy dalszej pracy

- Cały tekst interfejsu jest po polsku. Kwoty są w zł (helper `money`), a daty powstają przez `isoDay(offset)`.
- Stan zmienia się wyłącznie przez `update((s) => ({ ...s, ... }))`. Każdą istotną akcję administracyjną
  zapisuj przez `log(...)`.
- Nowy ekran wymaga: wpisu w `Route` i `parse()` w `router.ts`, `case` w `App.tsx`, ewentualnie
  wpisu w `roleRoute` i w `hostOnlyRoutes`, a także pozycji w menu w `Header.tsx`.
- Nowe uprawnienie dodaje się do typu `Permission` i do `permissionGroups` w `team.ts`.
- Nie mieszaj tytułu z rolą: o dostępie decyduje tylko `role.permissions`.
- Przy zmianie kształtu stanu zmień klucz `nestly-state-v1` albo dopisz migrację w `load()`,
  bo stary stan z `localStorage` jest łączony z seedem tylko płytko.

## 10. Uruchomienie makiety

```bash
cd design/makieta
pnpm install
pnpm dev        # podgląd na http://localhost:5174
```

## 11. Co zrobić, żeby była to prawdziwa platforma

Backend i baza danych (konta, rezerwacje, wiadomości w czasie rzeczywistym), prawdziwa autoryzacja,
uprawnienia sprawdzane po stronie serwera, płatności (np. Stripe), upload zdjęć, prawdziwa mapa
(np. Mapbox lub Leaflet) z geokodowaniem, e-maile i SMS-y, a do AI Vibe model językowy lub
wyszukiwanie wektorowe.
