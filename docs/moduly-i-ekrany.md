# Moduły Nestly i ekrany projektu

Opis implementacji odnosi się do gałęzi `main` z 19 grudnia 2026 r. (commit `e40ad5c`). Numery PR wskazują prace zespołu, które w tym dniu były otwarte i nie należały jeszcze do `main`.

Galeria zawiera zrzuty ekranów referencyjnej makiety z katalogu `design/ekrany/`. Obrazy pokazują założony wygląd produktu; nie są zrzutami działającej aplikacji.

## Moduły

| Moduł | Użytkownicy | Zakres | Kod i stan na `main` |
|--|--|--|--|
| Wyszukiwanie i katalog | Gość | Wyszukiwanie noclegów, filtry, sortowanie, lista ofert i mapa. | `HomeController`, `HotelController`, `HotelAvailabilityService`; poprawki katalogu i mapy w [PR #39](https://github.com/konraddr/Nestly_hotel/pull/39). |
| Szczegóły oferty i rezerwacja | Gość | Zdjęcia, opis, udogodnienia, opinie, dostępność pokoju, dodatki i cena rezerwacji. | `HotelController`, `BookingController`, `HotelAvailabilityService`, widoki `resources/views/hotels/`. |
| Rezerwacje | Gość, gospodarz | Rezerwacje, płatność symulowana, anulowanie, prośby ze statusem oczekującym i ich obsługa. | `BookingService`, `BookingRequestController`, `HotelBookingService`; odświeżony panel rezerwacji gospodarza jest w [PR #45](https://github.com/konraddr/Nestly_hotel/pull/45). |
| Panel gospodarza | Gospodarz, pracownik | Obiekty, pokoje, zdjęcia, kreator oferty, rezerwacje, pracownicy i statystyki. | `HotelController`, `RoomController`, `PropertyWizardController`, `HotelWorkerController`; dashboard i statystyki są rozwijane w [PR #41](https://github.com/konraddr/Nestly_hotel/pull/41). |
| Wiadomości i powiadomienia | Gość, gospodarz, pracownik | Skrzynka rozmów, wysyłanie wiadomości, powiadomienia w aplikacji i Web Push. | `InboxController`, `MessageController`, `NotificationController`, `MessageNotificationService`; dzwonek i lista powiadomień są w [PR #40](https://github.com/konraddr/Nestly_hotel/pull/40). |
| Zespół i uprawnienia | Właściciel, pracownik | Zapraszanie pracowników, przypisanie do obiektu, role i kontrola dostępu do modułów. | `TeamController`, `HotelRoleController`, `HotelAccessService`; podstawowa obsługa i testy uprawnień są w `main`. |
| Raporty gospodarza | Gospodarz | Przychody i obłożenie, eksport raportu. | `ReportController`, `ReportStatusService`; widok raportów gospodarza jest w [PR #42](https://github.com/konraddr/Nestly_hotel/pull/42). |
| Panel administratora | Administrator | Użytkownicy, obiekty, opinie, zgłoszenia i ustawienia platformy. | `AdminPanelController`, `AdminUserController`, `AdminHotelController`, `AdminReviewController`, `AdminReportController`, `PlatformSettingsController`; moderacja ofert (T68) stanowi zależność dla dziennika zdarzeń (T70). |
| Konto użytkownika | Każdy zalogowany użytkownik | Profil, hasło, 2FA oraz symulowane metody płatności i wypłaty. | `ProfileController`, `TwoFactorController`, `PaymentSettingsController`; ustawienia powiadomień i sesji są w [PR #44](https://github.com/konraddr/Nestly_hotel/pull/44). |

## Przepływ żądania

```text
przeglądarka → routes/ → kontroler → serwis i walidacja → model Eloquent → PostgreSQL → widok Blade
```

Trasy modułów są organizowane w `routes/modules/`, logika biznesowa znajduje się w `app/Services/`, a widoki w `resources/views/`. Dostęp do paneli i obiektów sprawdzają middleware, policies i `HotelAccessService`.

## Ekrany referencyjne

### Gość

<details>
<summary>Strona główna, oferta i rezerwacje</summary>

![Strona główna i wyszukiwanie](../design/ekrany/01-strona-glowna.png)

![Szczegóły oferty](../design/ekrany/02-szczegoly-oferty.png)

![Moje rezerwacje](../design/ekrany/03-moje-rezerwacje.png)

</details>

### Gospodarz i pracownik

<details>
<summary>Kreator oferty, obiekty, wiadomości, raporty i zespół</summary>

![Zostań gospodarzem](../design/ekrany/04-zostan-gospodarzem.png)

![Kreator oferty](../design/ekrany/05-kreator-oferty.png)

![Moje obiekty](../design/ekrany/06-moje-obiekty.png)

![Wiadomości](../design/ekrany/07-wiadomosci.png)

![Raporty i zgłoszenia](../design/ekrany/08-raporty-i-zgloszenia.png)

![Niezapłacone rezerwacje](../design/ekrany/09-niezaplacone-rezerwacje.png)

![Zespół](../design/ekrany/10-zespol.png)

![Zespół i role](../design/ekrany/11-zespol-role.png)

</details>

### Administrator

<details>
<summary>Panel, moderacja, użytkownicy, dziennik i ustawienia</summary>

![Panel administratora](../design/ekrany/12-panel-administratora.png)

![Moderacja](../design/ekrany/13-admin-moderacja.png)

![Użytkownicy](../design/ekrany/14-admin-uzytkownicy.png)

![Dziennik zdarzeń](../design/ekrany/15-admin-dziennik.png)

![Ustawienia platformy](../design/ekrany/16-admin-ustawienia-platformy.png)

</details>

### Konto

<details>
<summary>Ustawienia konta</summary>

![Ustawienia konta](../design/ekrany/17-ustawienia-konta.png)

</details>
