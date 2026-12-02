import { ReactNode } from "react";
import { Booking } from "../data";
import { Icon, IconName } from "../icons";
import { navigate, Route } from "../router";
import { useStore } from "../store";
import { Permission, Role, roleRoute } from "../team";

export type Mode = "guest" | "host";
type NavItem = { name: Route["name"]; path: string; label: string; icon: IconName };

const guestSections: { label: string; items: NavItem[] }[] = [
  {
    label: "Podróże",
    items: [
      { name: "explore", path: "", label: "Odkrywaj noclegi", icon: "compass" },
      { name: "trips", path: "trips", label: "Moje rezerwacje", icon: "suitcase" },
      { name: "inbox", path: "inbox", label: "Wiadomości", icon: "inbox" },
    ],
  },
  {
    label: "Konto",
    items: [{ name: "settings", path: "settings", label: "Ustawienia konta", icon: "settings" }],
  },
];

const hostSections: { label: string; items: NavItem[] }[] = [
  {
    label: "Zarządzanie",
    items: [
      { name: "host", path: "host", label: "Moje obiekty", icon: "home" },
      { name: "add-property", path: "add-property", label: "Dodaj obiekt", icon: "plus" },
      { name: "unpaid", path: "unpaid", label: "Niezapłacone rezerwacje", icon: "card" },
      { name: "reports", path: "reports", label: "Zgłoszenia i raporty", icon: "flag" },
      { name: "inbox", path: "inbox", label: "Wiadomości od gości", icon: "inbox" },
    ],
  },
  {
    label: "Organizacja",
    items: [
      { name: "team", path: "team", label: "Zespół i role", icon: "users" },
      { name: "admin", path: "admin", label: "Panel Super Admina", icon: "shield" },
    ],
  },
  {
    label: "Konto",
    items: [{ name: "settings", path: "settings", label: "Ustawienia konta", icon: "settings" }],
  },
];

/** Routes that only make sense in one workspace; the rest (inbox, settings) follow the last chosen mode. */
export const hostOnlyRoutes: Route["name"][] = [
  "host",
  "add-property",
  "unpaid",
  "reports",
  "team",
  "staff",
  "admin",
];
const guestOnlyRoutes: Route["name"][] = ["explore", "listing", "trips", "become-host"];

export function modeFor(route: Route, stored: Mode, hasHosting: boolean): Mode {
  if (!hasHosting) return "guest";
  if (hostOnlyRoutes.includes(route.name)) return "host";
  if (guestOnlyRoutes.includes(route.name)) return "guest";
  return stored;
}

export function useMode(route: Route): Mode {
  const { mode, hasHosting } = useStore();
  return modeFor(route, mode, hasHosting);
}

/** Conversations relevant to a workspace: guests talk to hosts, hosts talk to guests; support is shared. */
export const conversationInMode = (role: string, mode: Mode) =>
  role === "Wsparcie" || (mode === "host" ? role === "Gość" : role === "Gospodarz");

/** First management screen the current actor is allowed to open. */
export function hostHome(canAny: (p: Permission[]) => boolean) {
  return (
    ["host", "reports", "unpaid", "inbox", "team", "admin"].find((r) => routeAllowed(r, canAny)) ??
    "settings"
  );
}

export function routeAllowed(name: string, canAny: (p: Permission[]) => boolean) {
  const required = roleRoute[name];
  return !required || canAny(required);
}

export function AccountShell({
  route,
  children,
  wide,
}: {
  route: Route;
  children: ReactNode;
  wide?: boolean;
}) {
  const { conversations, bookings, tickets, canAny, listings, platformUsers, hasHosting } =
    useStore();
  const mode = useMode(route);
  const sections = mode === "host" ? hostSections : guestSections;
  const counts: Partial<Record<Route["name"], number>> = {
    inbox: conversations
      .filter((c) => conversationInMode(c.role, mode))
      .reduce((s, c) => s + c.unread, 0),
    unpaid: bookings.filter((b) => b.side === "host" && !b.paid && b.status !== "cancelled").length,
    trips: bookings.filter(
      (b) => b.side === "guest" && (b.status === "confirmed" || b.status === "pending"),
    ).length,
    reports: tickets.filter((t) => t.status !== "Rozwiązane").length,
    admin:
      listings.filter((l) => l.status === "review").length +
      platformUsers.filter((u) => u.status === "unverified").length,
  };
  return (
    <div className={`account ${wide ? "wide" : ""}`}>
      <nav
        className={`account-nav mode-${mode}`}
        aria-label={mode === "host" ? "Panel zarządzania" : "Panel podróżnego"}
      >
        <span className={`nav-mode ${mode}`}>
          <Icon name={mode === "host" ? "home" : "suitcase"} size={14} />
          {mode === "host" ? "Tryb: Zarządzaj" : "Tryb: Podróżuj"}
        </span>
        {sections.map((section) => {
          const items = section.items.filter((item) => routeAllowed(item.name, canAny));
          if (!items.length) return null;
          return (
            <div key={section.label}>
              <p>{section.label}</p>
              {items.map((item) => (
                <button
                  key={item.path}
                  className={
                    route.name === item.name || (item.name === "team" && route.name === "staff")
                      ? "current"
                      : ""
                  }
                  onClick={() => navigate(item.path)}
                >
                  <Icon name={item.icon} size={17} />
                  <span>{item.label}</span>
                  {!!counts[item.name] && (
                    <b className={item.name === "unpaid" || item.name === "admin" ? "alert" : ""}>
                      {counts[item.name]}
                    </b>
                  )}
                </button>
              ))}
            </div>
          );
        })}
        {mode === "guest" && !hasHosting && (
          <button className="nav-cta" onClick={() => navigate("become-host")}>
            <Icon name="home" size={18} />
            <span>
              <strong>Zostań gospodarzem</strong>
              <small>Wynajmij dom, apartament lub hotel</small>
            </span>
          </button>
        )}
      </nav>
      <div className="account-content">{children}</div>
    </div>
  );
}

export function PageTitle({
  eyebrow,
  title,
  text,
  actions,
}: {
  eyebrow?: string;
  title: string;
  text?: string;
  actions?: ReactNode;
}) {
  return (
    <div className="page-title">
      <div>
        {eyebrow && <p className="eyebrow">{eyebrow}</p>}
        <h1>{title}</h1>
        {text && <p>{text}</p>}
      </div>
      {actions && <div className="page-actions">{actions}</div>}
    </div>
  );
}

export function Stat({
  label,
  value,
  hint,
  icon,
  tone = "neutral",
}: {
  label: string;
  value: ReactNode;
  hint?: ReactNode;
  icon: IconName;
  tone?: "neutral" | "coral" | "blue" | "green" | "amber";
}) {
  return (
    <div className="stat">
      <span className={`stat-icon ${tone}`}>
        <Icon name={icon} size={18} />
      </span>
      <p>{label}</p>
      <strong>{value}</strong>
      {hint && <small>{hint}</small>}
    </div>
  );
}

const statusMap: Record<Booking["status"], { label: string; tone: string }> = {
  confirmed: { label: "Potwierdzona", tone: "green" },
  pending: { label: "Oczekuje", tone: "amber" },
  completed: { label: "Zakończona", tone: "gray" },
  cancelled: { label: "Anulowana", tone: "red" },
};

export function BookingStatus({ status }: { status: Booking["status"] }) {
  const s = statusMap[status];
  return (
    <span className={`pill ${s.tone}`}>
      <i />
      {s.label}
    </span>
  );
}

export function PaymentStatus({ booking }: { booking: Booking }) {
  if (booking.status === "cancelled") return <span className="pill gray">Zwrócono</span>;
  if (booking.paid)
    return (
      <span className="pill green">
        <Icon name="check" size={12} />
        Opłacona
      </span>
    );
  const overdue = booking.dueDate && booking.dueDate < new Date().toISOString().slice(0, 10);
  return (
    <span className={`pill ${overdue ? "red" : "amber"}`}>
      <Icon name="clock" size={12} />
      {overdue ? "Po terminie" : "Nieopłacona"}
    </span>
  );
}

export function Switch({
  checked,
  onChange,
  label,
}: {
  checked: boolean;
  onChange: (v: boolean) => void;
  label: string;
}) {
  return (
    <button
      type="button"
      role="switch"
      aria-checked={checked}
      aria-label={label}
      className={`switch ${checked ? "on" : ""}`}
      onClick={() => onChange(!checked)}
    >
      <span />
    </button>
  );
}

export function Modal({
  title,
  onClose,
  children,
  size,
}: {
  title: string;
  onClose: () => void;
  children: ReactNode;
  size?: "sm" | "md" | "lg";
}) {
  return (
    <div className="modal-backdrop" onMouseDown={(e) => e.target === e.currentTarget && onClose()}>
      <div className={`modal ${size ?? "md"}`} role="dialog" aria-modal="true" aria-label={title}>
        <div className="modal-head">
          <h2>{title}</h2>
          <button className="icon-only" onClick={onClose} aria-label="Zamknij">
            <Icon name="close" size={18} />
          </button>
        </div>
        {children}
      </div>
    </div>
  );
}

export function Confirm({
  title,
  text,
  confirmLabel,
  danger,
  onConfirm,
  onClose,
}: {
  title: string;
  text: ReactNode;
  confirmLabel: string;
  danger?: boolean;
  onConfirm: () => void;
  onClose: () => void;
}) {
  return (
    <Modal title={title} onClose={onClose} size="sm">
      <p className="modal-text">{text}</p>
      <div className="modal-actions">
        <button className="ghost-button" onClick={onClose}>
          Anuluj
        </button>
        <button
          className={danger ? "danger-button" : "primary-button"}
          onClick={() => {
            onConfirm();
            onClose();
          }}
        >
          {confirmLabel}
        </button>
      </div>
    </Modal>
  );
}

export function Empty({
  icon,
  title,
  text,
  action,
}: {
  icon: IconName;
  title: string;
  text?: string;
  action?: ReactNode;
}) {
  return (
    <div className="empty">
      <Icon name={icon} size={22} />
      <strong>{title}</strong>
      {text && <span>{text}</span>}
      {action}
    </div>
  );
}

export function RoleBadge({ role }: { role?: Role }) {
  if (!role) return <span className="role-badge gray">Brak roli</span>;
  return (
    <span className={`role-badge ${role.color}`}>
      {role.system && <Icon name="shield" size={11} />}
      {role.name}
    </span>
  );
}

export function NoAccess({ route, permission }: { route: Route; permission?: string }) {
  const { actor, actorRole, isImpersonating, update } = useStore();
  return (
    <AccountShell route={route}>
      <div className="no-access">
        <span>
          <Icon name="lock" size={26} />
        </span>
        <h1>Brak dostępu do tego panelu</h1>
        <p>
          {actor.status !== "active" ? (
            "Konto pracownika jest nieaktywne lub zawieszone."
          ) : (
            <>
              Rola <strong>{actorRole.name}</strong> nie ma uprawnienia
              {permission ? <> „{permission}”</> : null}. Poproś administratora o rozszerzenie roli.
            </>
          )}
        </p>
        <div>
          <button className="ghost-button" onClick={() => navigate("")}>
            Wróć do wyszukiwania
          </button>
          {isImpersonating && (
            <button
              className="primary-button"
              onClick={() =>
                update((s) => ({
                  ...s,
                  currentStaffId: s.staff.find((m) => m.owner)?.id ?? s.currentStaffId,
                }))
              }
            >
              Wróć do konta właściciela
            </button>
          )}
        </div>
      </div>
    </AccountShell>
  );
}
