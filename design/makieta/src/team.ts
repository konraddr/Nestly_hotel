import type { IconName } from "./icons";
import { isoDay } from "./data";

export type Permission =
  | "bookings.view"
  | "bookings.manage"
  | "payments.manage"
  | "listings.view"
  | "listings.edit"
  | "listings.publish"
  | "inbox.reply"
  | "tickets.manage"
  | "reports.view"
  | "reports.export"
  | "staff.view"
  | "staff.manage"
  | "roles.manage"
  | "moderation.manage"
  | "platform.admin";

export const permissionGroups: { label: string; icon: IconName; items: { key: Permission; label: string; text: string }[] }[] = [
  { label: "Rezerwacje", icon: "calendar", items: [
    { key: "bookings.view", label: "Podgląd rezerwacji", text: "Kalendarz, zameldowania, dane gości" },
    { key: "bookings.manage", label: "Akceptowanie i anulowanie", text: "Odpowiadanie na prośby o rezerwację" },
    { key: "payments.manage", label: "Płatności i kary", text: "Zaległości, przypomnienia, naliczanie kar" },
  ] },
  { label: "Obiekty", icon: "home", items: [
    { key: "listings.view", label: "Podgląd obiektów", text: "Panel Moje obiekty i statystyki" },
    { key: "listings.edit", label: "Dodawanie i edycja", text: "Kreator ofert, ceny, zdjęcia" },
    { key: "listings.publish", label: "Publikacja i wstrzymywanie", text: "Zmiana widoczności i usuwanie ofert" },
  ] },
  { label: "Komunikacja", icon: "chat", items: [
    { key: "inbox.reply", label: "Czat z gośćmi", text: "Skrzynka odbiorcza i odpowiedzi" },
    { key: "tickets.manage", label: "Obsługa zgłoszeń", text: "Zmiana statusu zgłoszeń i odpowiedzi" },
  ] },
  { label: "Raporty", icon: "chart", items: [
    { key: "reports.view", label: "Podgląd raportów", text: "Przychody, obłożenie, zgłoszenia" },
    { key: "reports.export", label: "Eksport danych", text: "Pobieranie raportów CSV i druk" },
  ] },
  { label: "Zespół", icon: "users", items: [
    { key: "staff.view", label: "Podgląd zespołu", text: "Lista pracowników i ich profile" },
    { key: "staff.manage", label: "Zarządzanie pracownikami", text: "Zapraszanie, nadawanie ról i tytułów" },
    { key: "roles.manage", label: "Role i tytuły", text: "Tworzenie ról, edycja uprawnień, tytuły" },
  ] },
  { label: "Platforma", icon: "shield", items: [
    { key: "moderation.manage", label: "Moderacja", text: "Zatwierdzanie ofert, blokowanie kont" },
    { key: "platform.admin", label: "Super Admin", text: "Ustawienia platformy, prowizja, dziennik" },
  ] },
];

export const allPermissions = permissionGroups.flatMap((g) => g.items.map((i) => i.key));
export const permissionLabel = Object.fromEntries(permissionGroups.flatMap((g) => g.items.map((i) => [i.key, i.label]))) as Record<Permission, string>;

export type RoleColor = "coral" | "blue" | "green" | "amber" | "violet" | "gray";
export const roleColors: RoleColor[] = ["coral", "blue", "green", "amber", "violet", "gray"];

export type Role = {
  id: string;
  name: string;
  description: string;
  color: RoleColor;
  permissions: Permission[];
  system?: boolean;
};

export type StaffStatus = "active" | "invited" | "suspended";

export type StaffMember = {
  id: string;
  name: string;
  initials: string;
  email: string;
  phone: string;
  title: string;
  roleId: string;
  properties: number[];
  status: StaffStatus;
  joinedAt: string;
  lastActive: string;
  languages: string[];
  note: string;
  owner?: boolean;
};

export type PlatformUser = {
  id: string;
  name: string;
  initials: string;
  email: string;
  type: "Gość" | "Gospodarz" | "Hotel";
  status: "active" | "blocked" | "unverified";
  joinedAt: string;
  bookings: number;
  listings: number;
  reports: number;
};

export type AuditEntry = { id: string; actor: string; action: string; target: string; time: string; tone: "blue" | "green" | "amber" | "coral" | "gray" };

export type Platform = {
  commission: number;
  guestFee: number;
  reviewNewListings: boolean;
  aiVibe: boolean;
  maintenance: boolean;
  maintenanceText: string;
  minPrice: number;
};

export const seedRoles: Role[] = [
  { id: "super-admin", name: "Super Admin", description: "Pełny dostęp do platformy, zespołu i ustawień.", color: "coral", permissions: allPermissions, system: true },
  { id: "manager", name: "Menedżer obiektów", description: "Prowadzi obiekty, rezerwacje i zespół operacyjny.", color: "blue", permissions: ["bookings.view", "bookings.manage", "payments.manage", "listings.view", "listings.edit", "listings.publish", "inbox.reply", "tickets.manage", "reports.view", "reports.export", "staff.view"] },
  { id: "reception", name: "Recepcja", description: "Obsługa gości, zameldowania i komunikacja.", color: "green", permissions: ["bookings.view", "bookings.manage", "listings.view", "inbox.reply"] },
  { id: "finance", name: "Księgowość", description: "Płatności, zaległości i raporty finansowe.", color: "amber", permissions: ["bookings.view", "payments.manage", "reports.view", "reports.export"] },
  { id: "housekeeping", name: "Housekeeping", description: "Sprzątanie i przygotowanie obiektów.", color: "gray", permissions: ["bookings.view", "listings.view"] },
  { id: "moderator", name: "Moderator platformy", description: "Weryfikuje oferty i konta użytkowników.", color: "violet", permissions: ["moderation.manage", "tickets.manage", "reports.view", "staff.view"] },
];

export const seedTitles = [
  "Właścicielka",
  "Dyrektor operacyjny",
  "Kierownik recepcji",
  "Recepcjonista",
  "Specjalista ds. rozliczeń",
  "Koordynator housekeepingu",
  "Concierge",
  "Specjalista ds. jakości",
];

export const seedStaff: StaffMember[] = [
  { id: "st-owner", name: "Katarzyna Nowak", initials: "KN", email: "katarzyna.nowak@email.pl", phone: "+48 600 123 456", title: "Właścicielka", roleId: "super-admin", properties: [], status: "active", joinedAt: isoDay(-1210), lastActive: "Teraz", languages: ["Polski", "Angielski"], note: "Założycielka konta.", owner: true },
  { id: "st-2", name: "Michał Kamiński", initials: "MK", email: "michal.kaminski@nestly.pl", phone: "+48 601 220 118", title: "Dyrektor operacyjny", roleId: "manager", properties: [], status: "active", joinedAt: isoDay(-540), lastActive: "15 min temu", languages: ["Polski", "Angielski", "Niemiecki"], note: "Odpowiada za wszystkie obiekty w Warszawie." },
  { id: "st-3", name: "Zuzanna Wójcik", initials: "ZW", email: "zuzanna.wojcik@nestly.pl", phone: "+48 602 845 900", title: "Kierownik recepcji", roleId: "reception", properties: [1, 3], status: "active", joinedAt: isoDay(-300), lastActive: "1 godz. temu", languages: ["Polski", "Angielski", "Hiszpański"], note: "" },
  { id: "st-4", name: "Adam Lis", initials: "AL", email: "adam.lis@nestly.pl", phone: "+48 603 101 404", title: "Specjalista ds. rozliczeń", roleId: "finance", properties: [], status: "active", joinedAt: isoDay(-210), lastActive: "Wczoraj", languages: ["Polski"], note: "" },
  { id: "st-5", name: "Oksana Hrytsenko", initials: "OH", email: "oksana.h@nestly.pl", phone: "+48 604 332 781", title: "Koordynator housekeepingu", roleId: "housekeeping", properties: [4, 7], status: "active", joinedAt: isoDay(-120), lastActive: "3 godz. temu", languages: ["Ukraiński", "Polski"], note: "Dostępna w weekendy." },
  { id: "st-6", name: "Bartosz Krawczyk", initials: "BK", email: "bartosz.k@nestly.pl", phone: "+48 605 876 210", title: "Specjalista ds. jakości", roleId: "moderator", properties: [], status: "active", joinedAt: isoDay(-60), lastActive: "2 dni temu", languages: ["Polski", "Angielski"], note: "" },
  { id: "st-7", name: "Natalia Pawlak", initials: "NP", email: "natalia.pawlak@nestly.pl", phone: "+48 606 990 015", title: "Recepcjonista", roleId: "reception", properties: [4], status: "invited", joinedAt: isoDay(-2), lastActive: "Nie zalogowano", languages: ["Polski", "Francuski"], note: "" },
];

export const seedPlatformUsers: PlatformUser[] = [
  { id: "u1", name: "Tomasz Wiśniewski", initials: "TW", email: "tomasz.w@email.pl", type: "Gość", status: "active", joinedAt: isoDay(-400), bookings: 7, listings: 0, reports: 0 },
  { id: "u2", name: "Aurora Hotels Sp. z o.o.", initials: "AH", email: "kontakt@aurorahotels.pl", type: "Hotel", status: "active", joinedAt: isoDay(-900), bookings: 0, listings: 12, reports: 1 },
  { id: "u3", name: "Marta Zielińska", initials: "MZ", email: "marta.z@email.pl", type: "Gospodarz", status: "active", joinedAt: isoDay(-640), bookings: 3, listings: 1, reports: 0 },
  { id: "u4", name: "Vistula Group", initials: "VG", email: "biuro@vistulagroup.pl", type: "Hotel", status: "unverified", joinedAt: isoDay(-14), bookings: 0, listings: 4, reports: 0 },
  { id: "u5", name: "Krzysztof Nowicki", initials: "KN", email: "k.nowicki@email.pl", type: "Gospodarz", status: "blocked", joinedAt: isoDay(-80), bookings: 0, listings: 2, reports: 4 },
  { id: "u6", name: "Anna Kowalczyk", initials: "AK", email: "anna.k@email.pl", type: "Gość", status: "active", joinedAt: isoDay(-220), bookings: 11, listings: 0, reports: 0 },
  { id: "u7", name: "Julia Mazur", initials: "JM", email: "julia.mazur@email.pl", type: "Gość", status: "unverified", joinedAt: isoDay(-3), bookings: 1, listings: 0, reports: 0 },
  { id: "u8", name: "Piotr Lewandowski", initials: "PL", email: "piotr.l@email.pl", type: "Gość", status: "active", joinedAt: isoDay(-31), bookings: 2, listings: 0, reports: 1 },
];

export const seedPlatform: Platform = {
  commission: 3,
  guestFee: 8,
  reviewNewListings: true,
  aiVibe: true,
  maintenance: false,
  maintenanceText: "W nocy z soboty na niedzielę (01:00–03:00) planujemy prace serwisowe. Rezerwacje mogą być chwilowo niedostępne.",
  minPrice: 50,
};

export const seedAudit: AuditEntry[] = [
  { id: "a1", actor: "Katarzyna Nowak", action: "zaprosiła pracownika", target: "Natalia Pawlak (Recepcja)", time: "2 dni temu", tone: "blue" },
  { id: "a2", actor: "Bartosz Krawczyk", action: "zablokował konto", target: "Krzysztof Nowicki", time: "4 dni temu", tone: "coral" },
  { id: "a3", actor: "Katarzyna Nowak", action: "zmieniła uprawnienia roli", target: "Księgowość", time: "1 tydz. temu", tone: "amber" },
  { id: "a4", actor: "Michał Kamiński", action: "nadał tytuł", target: "Zuzanna Wójcik → Kierownik recepcji", time: "2 tyg. temu", tone: "green" },
];

export const roleRoute: Partial<Record<string, Permission[]>> = {
  host: ["listings.view"],
  "add-property": ["listings.edit"],
  unpaid: ["payments.manage"],
  reports: ["reports.view", "tickets.manage"],
  inbox: ["inbox.reply"],
  team: ["staff.view"],
  staff: ["staff.view"],
  admin: ["platform.admin", "moderation.manage"],
};
