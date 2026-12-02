import type { IconName } from "./icons";

export type Amenity =
  | "Wi-Fi"
  | "Basen"
  | "Parking"
  | "Klimatyzacja"
  | "Śniadanie"
  | "Kuchnia"
  | "Zwierzęta"
  | "Telewizor";
export type Vibe = "Spokój" | "Romantycznie" | "Miejski puls" | "Dla rodzin" | "Praca zdalna";
export type ListingStatus = "active" | "paused" | "draft" | "review" | "blocked";

export type Listing = {
  id: number;
  title: string;
  location: string;
  city: string;
  type: string;
  kind: "Apartament" | "Hotel" | "Dom" | "Pokój";
  images: string[];
  badge: "Super Gospodarz" | "Zweryfikowany Hotel" | "Nowość";
  amenities: Amenity[];
  rating: number;
  reviews: number;
  price: number;
  oldPrice?: number;
  scarcity?: boolean;
  vibes: Vibe[];
  x: number;
  y: number;
  host: string;
  hostInitials: string;
  ownedByMe: boolean;
  status: ListingStatus;
  description: string;
  maxGuests: number;
  bedrooms: number;
  bathrooms: number;
  instant: boolean;
  cancellation: "Elastyczne" | "Umiarkowane" | "Restrykcyjne";
  occupancy: number;
  views: number;
};

export type BookingStatus = "confirmed" | "pending" | "completed" | "cancelled";

export type Booking = {
  id: string;
  listingId: number;
  side: "guest" | "host";
  guestName: string;
  guestInitials: string;
  checkIn: string;
  checkOut: string;
  guests: number;
  total: number;
  status: BookingStatus;
  paid: boolean;
  dueDate?: string;
  penalty?: number;
  reminders?: number;
  reviewed?: boolean;
  createdAt: string;
};

export type Message = { id: string; from: "me" | "them"; text: string; time: string };

export type Conversation = {
  id: string;
  name: string;
  initials: string;
  role: "Gość" | "Gospodarz" | "Wsparcie";
  listingId?: number;
  bookingId?: string;
  unread: number;
  messages: Message[];
};

export type TicketStatus = "Otwarte" | "W toku" | "Rozwiązane";

export type Ticket = {
  id: string;
  subject: string;
  category: "Płatność" | "Rezerwacja" | "Obiekt" | "Bezpieczeństwo" | "Konto" | "Inne";
  priority: "Niski" | "Średni" | "Wysoki";
  status: TicketStatus;
  bookingId?: string;
  createdAt: string;
  messages: { id: string; from: "me" | "support"; text: string; time: string }[];
};

export type AppNotification = {
  id: string;
  icon: IconName;
  tone: "coral" | "blue" | "green" | "amber";
  title: string;
  text: string;
  time: string;
  read: boolean;
  link: string;
};

export type PaymentMethod = {
  id: string;
  brand: string;
  last4: string;
  expires: string;
  isDefault: boolean;
};

export type Settings = {
  name: string;
  email: string;
  phone: string;
  bio: string;
  language: string;
  currency: string;
  twoFactor: boolean;
  notify: {
    push: boolean;
    email: boolean;
    sms: boolean;
    marketing: boolean;
    bookings: boolean;
    messages: boolean;
  };
  payoutIban: string;
  payoutSchedule: "Po zameldowaniu" | "Co tydzień" | "Co miesiąc";
  methods: PaymentMethod[];
};

export const photo = (id: string, w = 900, h = 680) =>
  `https://images.unsplash.com/${id}?crop=entropy&cs=tinysrgb&fit=crop&fm=jpg&q=80&w=${w}&h=${h}`;

export const samplePhotos = [
  "photo-1781249144235-7dff19f6e7db",
  "photo-1772475385317-09f9ef320474",
  "photo-1781249144275-c04daed37031",
  "photo-1774716925801-cad665240e12",
  "photo-1536376072261-38c75010e6c9",
  "photo-1781249144049-dc1f8a2f5292",
  "photo-1611971263023-105938ce12ed",
  "photo-1683914791874-2dcb78e58e09",
].map((id) => photo(id));

export function isoDay(offset: number) {
  const date = new Date();
  date.setHours(12, 0, 0, 0);
  date.setDate(date.getDate() + offset);
  return date.toISOString().slice(0, 10);
}

export function nightsBetween(a: string, b: string) {
  return Math.max(1, Math.round((new Date(b).getTime() - new Date(a).getTime()) / 86400000));
}

export function formatDate(
  iso: string,
  opts: Intl.DateTimeFormatOptions = { day: "numeric", month: "short" },
) {
  return new Date(iso).toLocaleDateString("pl-PL", opts);
}

export function formatRange(a: string, b: string) {
  return `${formatDate(a)} – ${formatDate(b, { day: "numeric", month: "short", year: "numeric" })}`;
}

export const money = (value: number) => `${Math.round(value).toLocaleString("pl-PL")} zł`;

export const plural = (n: number, one: string, few: string, many: string) => {
  if (n === 1) return one;
  const mod10 = n % 10;
  const mod100 = n % 100;
  return mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14) ? few : many;
};

export const nightsLabel = (n: number) => `${n} ${plural(n, "noc", "noce", "nocy")}`;
export const guestsLabel = (n: number) => `${n} ${plural(n, "gość", "gości", "gości")}`;

export const amenityIcons: Record<Amenity, IconName> = {
  "Wi-Fi": "wifi",
  Basen: "pool",
  Parking: "parking",
  Klimatyzacja: "snow",
  Śniadanie: "coffee",
  Kuchnia: "kitchen",
  Zwierzęta: "paw",
  Telewizor: "tv",
};
export const allAmenities = Object.keys(amenityIcons) as Amenity[];
export const vibes: Vibe[] = [
  "Spokój",
  "Romantycznie",
  "Miejski puls",
  "Dla rodzin",
  "Praca zdalna",
];

export function serviceFee(subtotal: number) {
  return Math.round(subtotal * 0.08);
}
export function cityTax(nights: number, guests: number) {
  return nights * guests * 3;
}
export function bookingTotal(price: number, nights: number, guests: number) {
  const subtotal = price * nights;
  return subtotal + serviceFee(subtotal) + 60 + cityTax(nights, guests);
}

const desc = {
  loft: "Przestronny loft z panoramicznymi oknami i widokiem na Wisłę. Idealny na romantyczny weekend lub pracę zdalną: szybkie Wi-Fi, ergonomiczne biurko i ekspres do kawy. Kilka minut spacerem od bulwarów i Centrum Nauki Kopernik.",
  hotel:
    "Butikowy hotel w sercu Śródmieścia z całorocznym basenem, strefą spa i restauracją. Pokoje Deluxe oferują łóżko king-size, wannę i bezpłatny minibar. Recepcja czynna całą dobę.",
  studio:
    "Kameralne studio z prywatnym ogródkiem na zielonym Mokotowie. Cisza, dobra komunikacja i świeże pieczywo z lokalnej piekarni pod domem. Śniadanie w cenie.",
  family:
    "Rodzinny apartament z trzema sypialniami, dostępem do basenu w budynku i podziemnym parkingiem. W pobliżu Pałac w Wilanowie i duże place zabaw.",
  grand:
    "Nowoczesny hotel nad Wisłą z basenem na dachu i widokiem na panoramę miasta. Doskonała baza do zwiedzania Pragi i Stadionu Narodowego.",
  old: "Klimatyczny pokój w zabytkowej kamienicy przy Rynku Starego Miasta. Gospodyni chętnie poleci najlepsze kawiarnie i ukryte zakątki.",
  lake: "Drewniany domek nad Zalewem Zegrzyńskim z sauną, kominkiem i pomostem. Idealny na reset od miasta.",
};

export const seedListings: Listing[] = [
  {
    id: 1,
    title: "Loft z widokiem na Wisłę",
    location: "Powiśle, Warszawa",
    city: "Warszawa",
    type: "Cały apartament · 2 sypialnie",
    kind: "Apartament",
    images: [
      photo("photo-1771287490603-fbf9b6211cc3"),
      photo("photo-1781249144235-7dff19f6e7db"),
      photo("photo-1774716925801-cad665240e12"),
    ],
    badge: "Super Gospodarz",
    amenities: ["Wi-Fi", "Parking", "Klimatyzacja", "Kuchnia"],
    rating: 4.96,
    reviews: 128,
    price: 420,
    scarcity: true,
    vibes: ["Romantycznie", "Miejski puls", "Praca zdalna"],
    x: 58,
    y: 42,
    host: "Katarzyna Nowak",
    hostInitials: "KN",
    ownedByMe: true,
    status: "active",
    description: desc.loft,
    maxGuests: 4,
    bedrooms: 2,
    bathrooms: 1,
    instant: true,
    cancellation: "Elastyczne",
    occupancy: 91,
    views: 2840,
  },
  {
    id: 2,
    title: "Hotel Aurora Boutique & Spa",
    location: "Śródmieście, Warszawa",
    city: "Warszawa",
    type: "Hotel · Pokój Deluxe",
    kind: "Hotel",
    images: [
      photo("photo-1683914791874-2dcb78e58e09"),
      photo("photo-1549638441-b787d2e11f14"),
      photo("photo-1559004298-5da931d4b709"),
    ],
    badge: "Zweryfikowany Hotel",
    amenities: ["Wi-Fi", "Basen", "Parking", "Śniadanie"],
    rating: 4.89,
    reviews: 642,
    price: 590,
    oldPrice: 690,
    scarcity: true,
    vibes: ["Spokój", "Romantycznie"],
    x: 47,
    y: 54,
    host: "Aurora Hotels",
    hostInitials: "AH",
    ownedByMe: false,
    status: "active",
    description: desc.hotel,
    maxGuests: 2,
    bedrooms: 1,
    bathrooms: 1,
    instant: true,
    cancellation: "Umiarkowane",
    occupancy: 88,
    views: 9120,
  },
  {
    id: 3,
    title: "Studio Mokotów Garden",
    location: "Mokotów, Warszawa",
    city: "Warszawa",
    type: "Cały apartament · studio",
    kind: "Apartament",
    images: [
      photo("photo-1781249144049-dc1f8a2f5292"),
      photo("photo-1781249144275-c04daed37031"),
      photo("photo-1774716925888-190de2471de2"),
    ],
    badge: "Super Gospodarz",
    amenities: ["Wi-Fi", "Parking", "Śniadanie", "Zwierzęta"],
    rating: 4.92,
    reviews: 87,
    price: 250,
    vibes: ["Praca zdalna", "Spokój"],
    x: 49,
    y: 76,
    host: "Katarzyna Nowak",
    hostInitials: "KN",
    ownedByMe: true,
    status: "active",
    description: desc.studio,
    maxGuests: 2,
    bedrooms: 1,
    bathrooms: 1,
    instant: false,
    cancellation: "Elastyczne",
    occupancy: 78,
    views: 1460,
  },
  {
    id: 4,
    title: "Rodzinny apartament Wilanów",
    location: "Wilanów, Warszawa",
    city: "Warszawa",
    type: "Cały apartament · 3 sypialnie",
    kind: "Apartament",
    images: [
      photo("photo-1536376072261-38c75010e6c9"),
      photo("photo-1772475385317-09f9ef320474"),
      photo("photo-1604348825621-22800b6ed16d"),
    ],
    badge: "Super Gospodarz",
    amenities: ["Wi-Fi", "Basen", "Parking", "Kuchnia"],
    rating: 4.98,
    reviews: 54,
    price: 680,
    vibes: ["Dla rodzin", "Spokój"],
    x: 70,
    y: 84,
    host: "Katarzyna Nowak",
    hostInitials: "KN",
    ownedByMe: true,
    status: "active",
    description: desc.family,
    maxGuests: 6,
    bedrooms: 3,
    bathrooms: 2,
    instant: true,
    cancellation: "Umiarkowane",
    occupancy: 84,
    views: 1980,
  },
  {
    id: 5,
    title: "Grand Vistula Hotel",
    location: "Praga, Warszawa",
    city: "Warszawa",
    type: "Hotel · Pokój typu Superior",
    kind: "Hotel",
    images: [
      photo("photo-1690199827644-48689d87533e"),
      photo("photo-1600908389678-64b54d9cf054"),
      photo("photo-1776763255480-014a64ee137d"),
    ],
    badge: "Zweryfikowany Hotel",
    amenities: ["Wi-Fi", "Basen", "Klimatyzacja", "Telewizor"],
    rating: 4.81,
    reviews: 931,
    price: 360,
    vibes: ["Miejski puls", "Dla rodzin"],
    x: 73,
    y: 34,
    host: "Vistula Group",
    hostInitials: "VG",
    ownedByMe: false,
    status: "active",
    description: desc.grand,
    maxGuests: 3,
    bedrooms: 1,
    bathrooms: 1,
    instant: true,
    cancellation: "Restrykcyjne",
    occupancy: 82,
    views: 7400,
  },
  {
    id: 6,
    title: "Kameralny pokój przy Starówce",
    location: "Stare Miasto, Warszawa",
    city: "Warszawa",
    type: "Pokój prywatny · 1 łóżko",
    kind: "Pokój",
    images: [
      photo("photo-1611971263023-105938ce12ed"),
      photo("photo-1578898886225-c7c894047899"),
      photo("photo-1774716925810-e923c8206ed5"),
    ],
    badge: "Super Gospodarz",
    amenities: ["Wi-Fi", "Śniadanie", "Klimatyzacja"],
    rating: 4.9,
    reviews: 213,
    price: 310,
    vibes: ["Romantycznie", "Miejski puls"],
    x: 53,
    y: 26,
    host: "Marta Zielińska",
    hostInitials: "MZ",
    ownedByMe: false,
    status: "active",
    description: desc.old,
    maxGuests: 2,
    bedrooms: 1,
    bathrooms: 1,
    instant: false,
    cancellation: "Elastyczne",
    occupancy: 90,
    views: 3100,
  },
  {
    id: 7,
    title: "Domek nad Zalewem Zegrzyńskim",
    location: "Zegrze, mazowieckie",
    city: "Zegrze",
    type: "Cały dom · 2 sypialnie",
    kind: "Dom",
    images: [
      photo("photo-1604348825621-22800b6ed16d"),
      photo("photo-1781249144235-7dff19f6e7db"),
      photo("photo-1781249144275-c04daed37031"),
    ],
    badge: "Super Gospodarz",
    amenities: ["Wi-Fi", "Parking", "Kuchnia", "Zwierzęta"],
    rating: 4.94,
    reviews: 36,
    price: 520,
    vibes: ["Spokój", "Dla rodzin"],
    x: 30,
    y: 14,
    host: "Katarzyna Nowak",
    hostInitials: "KN",
    ownedByMe: true,
    status: "paused",
    description: desc.lake,
    maxGuests: 5,
    bedrooms: 2,
    bathrooms: 1,
    instant: false,
    cancellation: "Umiarkowane",
    occupancy: 63,
    views: 640,
  },
];

export const seedBookings: Booking[] = [
  {
    id: "NS-48211",
    listingId: 2,
    side: "guest",
    guestName: "Katarzyna Nowak",
    guestInitials: "KN",
    checkIn: isoDay(9),
    checkOut: isoDay(12),
    guests: 2,
    total: bookingTotal(590, 3, 2),
    status: "confirmed",
    paid: true,
    createdAt: isoDay(-12),
  },
  {
    id: "NS-48340",
    listingId: 6,
    side: "guest",
    guestName: "Katarzyna Nowak",
    guestInitials: "KN",
    checkIn: isoDay(34),
    checkOut: isoDay(36),
    guests: 2,
    total: bookingTotal(310, 2, 2),
    status: "pending",
    paid: false,
    dueDate: isoDay(3),
    createdAt: isoDay(-2),
  },
  {
    id: "NS-47102",
    listingId: 5,
    side: "guest",
    guestName: "Katarzyna Nowak",
    guestInitials: "KN",
    checkIn: isoDay(-40),
    checkOut: isoDay(-37),
    guests: 2,
    total: bookingTotal(360, 3, 2),
    status: "completed",
    paid: true,
    createdAt: isoDay(-70),
  },
  {
    id: "NS-46877",
    listingId: 6,
    side: "guest",
    guestName: "Katarzyna Nowak",
    guestInitials: "KN",
    checkIn: isoDay(-95),
    checkOut: isoDay(-93),
    guests: 1,
    total: bookingTotal(310, 2, 1),
    status: "completed",
    paid: true,
    reviewed: true,
    createdAt: isoDay(-120),
  },
  {
    id: "NS-48402",
    listingId: 1,
    side: "host",
    guestName: "Tomasz Wiśniewski",
    guestInitials: "TW",
    checkIn: isoDay(2),
    checkOut: isoDay(6),
    guests: 2,
    total: bookingTotal(420, 4, 2),
    status: "confirmed",
    paid: false,
    dueDate: isoDay(-1),
    reminders: 1,
    createdAt: isoDay(-6),
  },
  {
    id: "NS-48415",
    listingId: 4,
    side: "host",
    guestName: "Anna Kowalczyk",
    guestInitials: "AK",
    checkIn: isoDay(1),
    checkOut: isoDay(5),
    guests: 5,
    total: bookingTotal(680, 4, 5),
    status: "confirmed",
    paid: true,
    createdAt: isoDay(-20),
  },
  {
    id: "NS-48420",
    listingId: 3,
    side: "host",
    guestName: "Julia Mazur",
    guestInitials: "JM",
    checkIn: isoDay(4),
    checkOut: isoDay(7),
    guests: 1,
    total: bookingTotal(250, 3, 1),
    status: "pending",
    paid: false,
    dueDate: isoDay(2),
    createdAt: isoDay(-1),
  },
  {
    id: "NS-48431",
    listingId: 1,
    side: "host",
    guestName: "Lukas Becker",
    guestInitials: "LB",
    checkIn: isoDay(10),
    checkOut: isoDay(14),
    guests: 3,
    total: bookingTotal(420, 4, 3),
    status: "confirmed",
    paid: true,
    createdAt: isoDay(-9),
  },
  {
    id: "NS-48440",
    listingId: 4,
    side: "host",
    guestName: "Piotr Lewandowski",
    guestInitials: "PL",
    checkIn: isoDay(16),
    checkOut: isoDay(20),
    guests: 4,
    total: bookingTotal(680, 4, 4),
    status: "pending",
    paid: false,
    dueDate: isoDay(5),
    createdAt: isoDay(0),
  },
  {
    id: "NS-47990",
    listingId: 3,
    side: "host",
    guestName: "Ewa Dąbrowska",
    guestInitials: "ED",
    checkIn: isoDay(-8),
    checkOut: isoDay(-4),
    guests: 2,
    total: bookingTotal(250, 4, 2),
    status: "completed",
    paid: true,
    createdAt: isoDay(-30),
  },
  {
    id: "NS-47912",
    listingId: 1,
    side: "host",
    guestName: "Sophie Martin",
    guestInitials: "SM",
    checkIn: isoDay(-16),
    checkOut: isoDay(-12),
    guests: 2,
    total: bookingTotal(420, 4, 2),
    status: "completed",
    paid: true,
    createdAt: isoDay(-44),
  },
];

export const seedConversations: Conversation[] = [
  {
    id: "c1",
    name: "Tomasz Wiśniewski",
    initials: "TW",
    role: "Gość",
    listingId: 1,
    bookingId: "NS-48402",
    unread: 1,
    messages: [
      {
        id: "m1",
        from: "them",
        text: "Dzień dobry! Czy możliwe jest wcześniejsze zameldowanie około 12:00?",
        time: "Wczoraj, 18:20",
      },
      {
        id: "m2",
        from: "me",
        text: "Dzień dobry Tomaszu, sprawdzę grafik sprzątania i dam znać jutro rano.",
        time: "Wczoraj, 18:42",
      },
      {
        id: "m3",
        from: "them",
        text: "Super, dziękuję. Płatność zrobię dziś wieczorem, przepraszam za opóźnienie.",
        time: "09:14",
      },
    ],
  },
  {
    id: "c2",
    name: "Aurora Hotels",
    initials: "AH",
    role: "Gospodarz",
    listingId: 2,
    bookingId: "NS-48211",
    unread: 1,
    messages: [
      {
        id: "m1",
        from: "them",
        text: "Dziękujemy za rezerwację! Czy życzy sobie Pani transferu z lotniska?",
        time: "08:02",
      },
    ],
  },
  {
    id: "c3",
    name: "Julia Mazur",
    initials: "JM",
    role: "Gość",
    listingId: 3,
    bookingId: "NS-48420",
    unread: 0,
    messages: [
      { id: "m1", from: "them", text: "Czy w studiu jest suszarka do włosów?", time: "Pon, 11:05" },
      {
        id: "m2",
        from: "me",
        text: "Tak, jest w łazience w szafce pod umywalką.",
        time: "Pon, 11:30",
      },
    ],
  },
  {
    id: "c4",
    name: "Wsparcie Nestly",
    initials: "NS",
    role: "Wsparcie",
    unread: 0,
    messages: [
      {
        id: "m1",
        from: "them",
        text: "Witaj Katarzyno! Twój obiekt „Domek nad Zalewem” został wstrzymany na Twoją prośbę. Możesz go wznowić w każdej chwili w panelu Moje obiekty.",
        time: "12 cze",
      },
    ],
  },
];

export const seedTickets: Ticket[] = [
  {
    id: "ZG-1042",
    subject: "Gość nie opłacił rezerwacji NS-48402",
    category: "Płatność",
    priority: "Wysoki",
    status: "W toku",
    bookingId: "NS-48402",
    createdAt: isoDay(-1),
    messages: [
      {
        id: "t1",
        from: "me",
        text: "Termin płatności minął wczoraj, gość przyjeżdża za 2 dni. Proszę o wsparcie.",
        time: "Wczoraj, 10:12",
      },
      {
        id: "t2",
        from: "support",
        text: "Dziękujemy za zgłoszenie. Wysłaliśmy gościowi automatyczne przypomnienie. Jeśli płatność nie wpłynie w 24 h, możesz naliczyć opłatę lub anulować rezerwację bez kosztów.",
        time: "Wczoraj, 10:40",
      },
    ],
  },
  {
    id: "ZG-0987",
    subject: "Zmiana danych do wypłat",
    category: "Konto",
    priority: "Niski",
    status: "Rozwiązane",
    createdAt: isoDay(-21),
    messages: [
      {
        id: "t1",
        from: "me",
        text: "Zmieniłam bank, proszę o weryfikację nowego IBAN.",
        time: "3 tyg. temu",
      },
      {
        id: "t2",
        from: "support",
        text: "Nowy rachunek został zweryfikowany. Kolejna wypłata trafi na nowe konto.",
        time: "3 tyg. temu",
      },
    ],
  },
];

export const seedNotifications: AppNotification[] = [
  {
    id: "n1",
    icon: "card",
    tone: "coral",
    title: "Płatność po terminie",
    text: "Tomasz W. nie opłacił rezerwacji NS-48402 (Loft z widokiem na Wisłę).",
    time: "15 min temu",
    read: false,
    link: "unpaid",
  },
  {
    id: "n2",
    icon: "calendar",
    tone: "blue",
    title: "Nowa prośba o rezerwację",
    text: "Piotr L. chce zarezerwować Rodzinny apartament Wilanów na 4 noce.",
    time: "1 godz. temu",
    read: false,
    link: "host",
  },
  {
    id: "n3",
    icon: "star",
    tone: "amber",
    title: "Nowa opinia 5 ★",
    text: "Ewa D. oceniła Studio Mokotów Garden: „Cudowne miejsce, polecam!”",
    time: "Wczoraj",
    read: true,
    link: "host",
  },
  {
    id: "n4",
    icon: "check",
    tone: "green",
    title: "Wypłata zrealizowana",
    text: "3 840 zł przelano na konto •••• 4821.",
    time: "2 dni temu",
    read: true,
    link: "reports",
  },
];

export const seedSettings: Settings = {
  name: "Katarzyna Nowak",
  email: "katarzyna.nowak@email.pl",
  phone: "+48 600 123 456",
  bio: "Kocham podróże i gościnność. Prowadzę trzy apartamenty w Warszawie i domek nad Zalewem.",
  language: "Polski",
  currency: "PLN (zł)",
  twoFactor: true,
  notify: { push: true, email: true, sms: false, marketing: false, bookings: true, messages: true },
  payoutIban: "PL61 1090 1014 0000 0712 1981 4821",
  payoutSchedule: "Po zameldowaniu",
  methods: [
    { id: "pm1", brand: "Visa", last4: "4242", expires: "08/28", isDefault: true },
    { id: "pm2", brand: "Mastercard", last4: "8810", expires: "02/27", isDefault: false },
  ],
};
