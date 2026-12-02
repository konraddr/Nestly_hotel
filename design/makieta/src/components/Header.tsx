import { useEffect, useRef, useState } from "react";
import { Icon, IconName } from "../icons";
import { navigate, Route } from "../router";
import { useStore } from "../store";
import { conversationInMode, hostHome, routeAllowed, useMode } from "./ui";

const propertyKinds: { slug: string; label: string; text: string; icon: IconName }[] = [
  { slug: "hotel", label: "Hotel lub pensjonat", text: "Wiele pokoi, recepcja", icon: "door" },
  { slug: "dom", label: "Dom lub willa", text: "Cały dom dla gości", icon: "home" },
  { slug: "apartament", label: "Apartament", text: "Mieszkanie, loft, studio", icon: "building" },
  { slug: "pokoj", label: "Pokój", text: "Pokój w Twoim lokalu", icon: "bed" },
];

function useOutside(ref: React.RefObject<HTMLElement | null>, onOutside: () => void) {
  useEffect(() => {
    const handler = (event: MouseEvent) => {
      if (ref.current && !ref.current.contains(event.target as Node)) onOutside();
    };
    document.addEventListener("mousedown", handler);
    return () => document.removeEventListener("mousedown", handler);
  }, [ref, onOutside]);
}

export function Header({ route }: { route: Route }) {
  const {
    conversations,
    notifications,
    bookings,
    listings,
    tickets,
    settings,
    update,
    toast,
    staff,
    roles,
    platformUsers,
    actor,
    actorRole,
    isImpersonating,
    canAny,
    can,
    hasHosting,
    hostAccount,
    setMode,
  } = useStore();
  const [profileOpen, setProfileOpen] = useState(route.name === "explore");
  const [bellOpen, setBellOpen] = useState(false);
  const [addOpen, setAddOpen] = useState(false);
  const addRef = useRef<HTMLDivElement>(null);
  useOutside(addRef, () => setAddOpen(false));
  const profileRef = useRef<HTMLDivElement>(null);
  const bellRef = useRef<HTMLDivElement>(null);
  useOutside(profileRef, () => setProfileOpen(false));
  useOutside(bellRef, () => setBellOpen(false));

  const mode = useMode(route);
  const unreadMessages = conversations
    .filter((c) => conversationInMode(c.role, mode))
    .reduce((sum, c) => sum + c.unread, 0);
  const unreadNotifications = notifications.filter((n) => !n.read).length;
  const unpaid = bookings.filter(
    (b) => b.side === "host" && !b.paid && b.status !== "cancelled",
  ).length;
  const upcomingTrips = bookings.filter(
    (b) => b.side === "guest" && (b.status === "confirmed" || b.status === "pending"),
  ).length;
  const myListings = listings.filter((l) => l.ownedByMe).length;
  const openTickets = tickets.filter((t) => t.status !== "Rozwiązane").length;

  type MenuItem = { label: string; icon: IconName; path: string; meta?: number; tone?: "alert" };
  const guestMenu: MenuItem[] = [
    { label: "Odkrywaj noclegi", icon: "compass", path: "" },
    { label: "Moje rezerwacje", icon: "suitcase", path: "trips", meta: upcomingTrips },
    { label: "Wiadomości", icon: "inbox", path: "inbox", meta: unreadMessages },
    { label: "Ustawienia konta", icon: "settings", path: "settings" },
  ];
  const hostMenu: MenuItem[] = [
    { label: "Moje obiekty", icon: "home", path: "host", meta: myListings },
    { label: "Dodaj obiekt", icon: "plus", path: "add-property" },
    { label: "Wiadomości od gości", icon: "inbox", path: "inbox", meta: unreadMessages },
    { label: "Zgłoszenia i raporty", icon: "flag", path: "reports", meta: openTickets },
    { label: "Niezapłacone rezerwacje", icon: "card", path: "unpaid", meta: unpaid, tone: "alert" },
    {
      label: "Zespół i role",
      icon: "users",
      path: "team",
      meta: staff.filter((m) => m.status === "invited").length,
    },
    {
      label: "Panel Super Admina",
      icon: "shield",
      path: "admin",
      meta:
        listings.filter((l) => l.status === "review").length +
        platformUsers.filter((u) => u.status === "unverified").length,
    },
    { label: "Ustawienia konta", icon: "settings", path: "settings" },
  ];
  const menu = (mode === "host" ? hostMenu : guestMenu).filter((item) =>
    routeAllowed(item.path, canAny),
  );

  function goMode(next: "guest" | "host") {
    setMode(next);
    setProfileOpen(false);
    navigate(next === "host" ? hostHome(canAny) : "");
  }

  const switchable = staff.filter((m) => m.status === "active");

  function switchTo(id: string) {
    const member = staff.find((m) => m.id === id);
    if (!member) return;
    update((s) => ({ ...s, currentStaffId: id, hostAccount: true }));
    setProfileOpen(false);
    toast(
      member.owner ? "Wróciłeś do konta właściciela" : `Przeglądasz aplikację jako ${member.name}`,
      "info",
    );
  }

  const initials = isImpersonating
    ? actor.initials
    : settings.name
        .split(" ")
        .map((p) => p[0])
        .join("")
        .slice(0, 2)
        .toUpperCase();
  const displayName = isImpersonating ? actor.name : settings.name;

  function switchToNewGuest() {
    update((s) => ({
      ...s,
      hostAccount: false,
      mode: "guest",
      currentStaffId: s.staff.find((m) => m.owner)?.id ?? s.currentStaffId,
    }));
    setProfileOpen(false);
    navigate("");
    toast("Przeglądasz jako nowy podróżny bez obiektów", "info");
  }

  async function enablePush() {
    if (!("Notification" in window))
      return toast("Ta przeglądarka nie obsługuje powiadomień Web Push", "error");
    const permission = await Notification.requestPermission();
    if (permission === "granted") {
      update((s) => ({
        ...s,
        settings: { ...s.settings, notify: { ...s.settings.notify, push: true } },
      }));
      toast("Powiadomienia Web Push zostały włączone");
    } else toast("Nie udzielono zgody na powiadomienia", "info");
  }

  return (
    <header className="header">
      <a href="#/" className="logo" aria-label="Nestly – strona główna">
        <span>
          <Icon name="logo" size={19} />
        </span>
        nestly
      </a>

      {hasHosting ? (
        <div className="mode-toggle" role="tablist" aria-label="Tryb konta">
          <span className={`toggle-thumb ${mode}`} />
          <button
            role="tab"
            aria-selected={mode === "guest"}
            className={mode === "guest" ? "active" : ""}
            onClick={() => goMode("guest")}
          >
            <Icon name="suitcase" size={15} />
            Podróżuj <small>(Gość)</small>
          </button>
          <button
            role="tab"
            aria-selected={mode === "host"}
            className={mode === "host" ? "active" : ""}
            onClick={() => goMode("host")}
          >
            <Icon name="home" size={15} />
            Zarządzaj <small>(Gospodarz)</small>
          </button>
        </div>
      ) : (
        <span />
      )}

      <div className="header-actions">
        {!hasHosting && (
          <button className="host-cta" onClick={() => navigate("become-host")}>
            <Icon name="home" size={16} />
            <span>Zostań gospodarzem</span>
          </button>
        )}
        {mode === "host" && can("listings.edit") && (
          <div className="dropdown-anchor" ref={addRef}>
            <button
              className={`host-cta ${addOpen ? "open" : ""}`}
              aria-expanded={addOpen}
              aria-haspopup="menu"
              onClick={() => setAddOpen((o) => !o)}
            >
              <Icon name="plus" size={16} />
              <span>Dodaj obiekt</span>
              <Icon name="chevron" size={14} />
            </button>
            {addOpen && (
              <div className="dropdown add-menu" role="menu">
                <p>Co chcesz dodać?</p>
                {propertyKinds.map((k) => (
                  <button
                    key={k.slug}
                    role="menuitem"
                    onClick={() => {
                      setAddOpen(false);
                      navigate(`add-property/${k.slug}`);
                    }}
                  >
                    <span className="menu-icon">
                      <Icon name={k.icon} size={17} />
                    </span>
                    <span>
                      <strong>{k.label}</strong>
                      <small>{k.text}</small>
                    </span>
                  </button>
                ))}
              </div>
            )}
          </div>
        )}
        <button
          className={`icon-button ${route.name === "inbox" ? "current" : ""}`}
          aria-label={`Wiadomości, ${unreadMessages} nieprzeczytane`}
          onClick={() => navigate("inbox")}
        >
          <Icon name="chat" size={20} />
          {unreadMessages > 0 && <b>{unreadMessages}</b>}
        </button>

        <div className="dropdown-anchor" ref={bellRef}>
          <button
            className={`icon-button ${bellOpen ? "current" : ""}`}
            aria-label="Powiadomienia"
            aria-expanded={bellOpen}
            onClick={() => setBellOpen((o) => !o)}
          >
            <Icon name="bell" size={20} />
            {unreadNotifications > 0 && <i />}
          </button>
          {bellOpen && (
            <div className="dropdown notifications-menu">
              <div className="dropdown-head">
                <strong>Powiadomienia</strong>
                <button
                  onClick={() =>
                    update((s) => ({
                      ...s,
                      notifications: s.notifications.map((n) => ({ ...n, read: true })),
                    }))
                  }
                >
                  Oznacz wszystkie
                </button>
              </div>
              {!settings.notify.push && (
                <button className="push-banner" onClick={enablePush}>
                  <Icon name="zap" size={16} />
                  <span>
                    <strong>Włącz Web Push</strong>
                    <small>Bądź na bieżąco z rezerwacjami i płatnościami</small>
                  </span>
                  <Icon name="right" size={14} />
                </button>
              )}
              <div className="notification-list">
                {notifications.length === 0 && <p className="dropdown-empty">Brak powiadomień</p>}
                {notifications.map((n) => (
                  <button
                    key={n.id}
                    className={`notification ${n.read ? "" : "unread"}`}
                    onClick={() => {
                      update((s) => ({
                        ...s,
                        notifications: s.notifications.map((x) =>
                          x.id === n.id ? { ...x, read: true } : x,
                        ),
                      }));
                      setBellOpen(false);
                      navigate(n.link);
                    }}
                  >
                    <span className={`notification-icon ${n.tone}`}>
                      <Icon name={n.icon} size={16} />
                    </span>
                    <span>
                      <strong>{n.title}</strong>
                      <small>{n.text}</small>
                      <em>{n.time}</em>
                    </span>
                  </button>
                ))}
              </div>
              <button
                className="dropdown-foot"
                onClick={() => {
                  setBellOpen(false);
                  navigate("settings/notifications");
                }}
              >
                Ustawienia powiadomień
              </button>
            </div>
          )}
        </div>

        <div className="dropdown-anchor" ref={profileRef}>
          <button
            className={`avatar-button ${profileOpen ? "open" : ""}`}
            onClick={() => setProfileOpen((open) => !open)}
            aria-expanded={profileOpen}
            aria-haspopup="menu"
          >
            <span className={`avatar ${isImpersonating ? `tone-${actorRole.color}` : ""}`}>
              {initials}
            </span>
            <Icon name="chevron" size={14} />
          </button>
          {profileOpen && (
            <div className="dropdown profile-menu" role="menu">
              <div className="profile-head">
                <span
                  className={`avatar large ${isImpersonating ? `tone-${actorRole.color}` : ""}`}
                >
                  {initials}
                </span>
                <div>
                  <strong>{displayName}</strong>
                  <small>
                    {mode === "guest"
                      ? hasHosting
                        ? "Podróżny · gospodarz Nestly"
                        : "Podróżny · konto gościa"
                      : `${actorRole.name}${actor.title ? ` · ${actor.title}` : ""}`}
                  </small>
                </div>
                <span className="verified-dot" title="Konto zweryfikowane">
                  <Icon name="shield" size={13} />
                </span>
              </div>
              <div className="menu-items">
                {menu.map((item) => (
                  <button
                    role="menuitem"
                    key={item.label}
                    className={`${item.tone === "alert" && item.meta ? "alert" : ""} ${route.name === item.path ? "current" : ""}`}
                    onClick={() => {
                      setProfileOpen(false);
                      navigate(item.path);
                    }}
                  >
                    <span className="menu-icon">
                      <Icon name={item.icon} size={17} />
                    </span>
                    <span>{item.label}</span>
                    {!!item.meta && <b>{item.meta}</b>}
                  </button>
                ))}
              </div>
              {hasHosting ? (
                <button
                  className="mode-switch-item"
                  onClick={() => goMode(mode === "host" ? "guest" : "host")}
                >
                  <Icon name={mode === "host" ? "suitcase" : "home"} size={16} />
                  <span>
                    <strong>
                      {mode === "host" ? "Przełącz na podróżowanie" : "Przełącz na zarządzanie"}
                    </strong>
                    <small>
                      {mode === "host"
                        ? "Szukaj noclegów i rezerwuj"
                        : "Obiekty, rezerwacje, zespół"}
                    </small>
                  </span>
                </button>
              ) : (
                <button
                  className="mode-switch-item become"
                  onClick={() => {
                    setProfileOpen(false);
                    navigate("become-host");
                  }}
                >
                  <Icon name="home" size={16} />
                  <span>
                    <strong>Zostań gospodarzem</strong>
                    <small>Dodaj hotel, dom, apartament lub pokój</small>
                  </span>
                </button>
              )}
              <div className="staff-switch">
                <p>
                  <Icon name="eye" size={13} />
                  Przeglądaj jako (demo)
                </p>
                <div>
                  {switchable.map((m) => {
                    const role = roles.find((r) => r.id === m.roleId);
                    return (
                      <button
                        key={m.id}
                        role="menuitemradio"
                        aria-checked={hostAccount && m.id === actor.id}
                        className={hostAccount && m.id === actor.id ? "current" : ""}
                        title={`${m.name} – ${role?.name ?? "Brak roli"}`}
                        onClick={() => switchTo(m.id)}
                      >
                        <span className={`avatar sm tone-${role?.color ?? "gray"}`}>
                          {m.initials}
                        </span>
                        <span>
                          <strong>{m.name.split(" ")[0]}</strong>
                          <small>{role?.name}</small>
                        </span>
                      </button>
                    );
                  })}
                  <button
                    role="menuitemradio"
                    aria-checked={!hostAccount}
                    className={!hostAccount ? "current" : ""}
                    title="Nowy użytkownik bez obiektów"
                    onClick={switchToNewGuest}
                  >
                    <span className="avatar sm tone-gray">
                      <Icon name="user" size={14} />
                    </span>
                    <span>
                      <strong>Nowy gość</strong>
                      <small>Bez obiektów</small>
                    </span>
                  </button>
                </div>
              </div>
              <button
                className="logout"
                onClick={() => {
                  setProfileOpen(false);
                  toast("Wylogowano (wersja demonstracyjna)", "info");
                }}
              >
                <Icon name="logout" size={16} />
                Wyloguj się
              </button>
            </div>
          )}
        </div>
      </div>
    </header>
  );
}
