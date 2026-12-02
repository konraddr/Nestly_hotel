import { useState } from "react";
import { formatDate, Listing, money } from "../data";
import { Icon } from "../icons";
import { navigate, Route } from "../router";
import { useStore } from "../store";
import { Platform, PlatformUser } from "../team";
import {
  AccountShell,
  Confirm,
  Empty,
  Modal,
  PageTitle,
  RoleBadge,
  Stat,
  Switch,
} from "../components/ui";
import { staffStatus } from "./Team";

type Tab = "overview" | "users" | "moderation" | "staff" | "audit" | "platform";

const userStatus: Record<PlatformUser["status"], { label: string; tone: string }> = {
  active: { label: "Aktywny", tone: "green" },
  unverified: { label: "Niezweryfikowany", tone: "amber" },
  blocked: { label: "Zablokowany", tone: "red" },
};

export function Admin({ route, tab: rawTab }: { route: Route; tab?: string }) {
  const store = useStore();
  const {
    listings,
    bookings,
    staff,
    roles,
    audit,
    platform,
    platformUsers,
    tickets,
    update,
    toast,
    can,
    log,
    notify,
    reset,
  } = store;
  const isAdmin = can("platform.admin");
  const canModerate = can("moderation.manage");

  const tabs: [Tab, string, number | null, boolean][] = [
    ["overview", "Przegląd", null, isAdmin],
    [
      "moderation",
      "Moderacja ofert",
      listings.filter((l) => l.status === "review").length,
      canModerate,
    ],
    ["users", "Użytkownicy", platformUsers.length, isAdmin],
    ["staff", "Zespół i role", staff.length, isAdmin],
    ["audit", "Dziennik zdarzeń", null, isAdmin],
    ["platform", "Ustawienia platformy", null, isAdmin],
  ];
  const visible = tabs.filter((t) => t[3]);
  const tab: Tab = visible.some((t) => t[0] === rawTab) ? (rawTab as Tab) : visible[0][0];

  // users
  const [userQuery, setUserQuery] = useState("");
  const [userFilter, setUserFilter] = useState<"all" | PlatformUser["status"]>("all");
  const [blockUser, setBlockUser] = useState<PlatformUser | null>(null);
  // moderation
  const [modFilter, setModFilter] = useState<"review" | "active" | "blocked">("review");
  const [rejecting, setRejecting] = useState<Listing | null>(null);
  const [reason, setReason] = useState("");
  // audit
  const [auditQuery, setAuditQuery] = useState("");
  // platform
  const [draft, setDraft] = useState<Platform>(platform);
  const [resetOpen, setResetOpen] = useState(false);
  const platformDirty = JSON.stringify(draft) !== JSON.stringify(platform);

  const gmv = bookings.filter((b) => b.status !== "cancelled").reduce((s, b) => s + b.total, 0);
  const revenue = gmv * ((platform.commission + platform.guestFee) / 100);
  const reviewQueue = listings.filter((l) => l.status === "review");

  const setUser = (
    u: PlatformUser,
    status: PlatformUser["status"],
    action: string,
    tone: "green" | "coral",
  ) => {
    update((s) => ({
      ...s,
      platformUsers: s.platformUsers.map((x) => (x.id === u.id ? { ...x, status } : x)),
    }));
    log(action, `${u.name} (${u.type})`, tone);
    toast(
      `${u.name}: ${userStatus[status].label.toLowerCase()}`,
      tone === "coral" ? "info" : "success",
    );
  };

  const setListing = (
    l: Listing,
    status: Listing["status"],
    action: string,
    tone: "green" | "coral" | "amber",
  ) => {
    update((s) => ({
      ...s,
      listings: s.listings.map((x) => (x.id === l.id ? { ...x, status } : x)),
    }));
    log(action, l.title, tone);
  };

  function approve(l: Listing) {
    setListing(l, "active", "zatwierdził(a) ofertę", "green");
    if (l.ownedByMe)
      notify({
        icon: "check",
        tone: "green",
        link: `listing/${l.id}`,
        title: "Oferta opublikowana",
        text: `„${l.title}” przeszła weryfikację i jest widoczna dla gości.`,
      });
    toast("Oferta zatwierdzona i opublikowana");
  }

  function savePlatform() {
    if (draft.commission < 0 || draft.commission > 30)
      return toast("Prowizja gospodarza musi mieścić się w 0–30%", "error");
    if (draft.guestFee < 0 || draft.guestFee > 25)
      return toast("Opłata serwisowa musi mieścić się w 0–25%", "error");
    if (draft.minPrice < 1) return toast("Minimalna cena musi być większa od 0", "error");
    const changed = (Object.keys(draft) as (keyof Platform)[]).filter(
      (k) => draft[k] !== platform[k],
    );
    update((s) => ({ ...s, platform: draft }));
    log(
      "zmienił(a) ustawienia platformy",
      changed.map((k) => platformLabels[k]).join(", "),
      "amber",
    );
    toast("Ustawienia platformy zapisane");
  }

  function exportAudit() {
    const rows = [
      ["Czas", "Kto", "Akcja", "Obiekt"],
      ...audit.map((a) => [a.time, a.actor, a.action, a.target]),
    ];
    const csv = rows.map((r) => r.map((c) => `"${c.replace(/"/g, '""')}"`).join(";")).join("\n");
    const a = document.createElement("a");
    a.href = URL.createObjectURL(new Blob(["\ufeff" + csv], { type: "text/csv;charset=utf-8" }));
    a.download = "nestly-dziennik-zdarzen.csv";
    a.click();
    URL.revokeObjectURL(a.href);
    toast("Pobrano dziennik zdarzeń");
  }

  const users = platformUsers.filter(
    (u) =>
      (userFilter === "all" || u.status === userFilter) &&
      `${u.name} ${u.email}`.toLowerCase().includes(userQuery.toLowerCase()),
  );
  const modList = listings.filter((l) => l.status === modFilter);
  const auditRows = audit.filter((a) =>
    `${a.actor} ${a.action} ${a.target}`.toLowerCase().includes(auditQuery.toLowerCase()),
  );

  return (
    <AccountShell route={route}>
      <PageTitle
        eyebrow={isAdmin ? "Super Admin" : "Moderacja"}
        title={isAdmin ? "Panel Super Admina" : "Moderacja ofert"}
        text={
          isAdmin
            ? "Pełna kontrola nad platformą: użytkownicy, moderacja, zespół, uprawnienia i konfiguracja."
            : "Weryfikuj nowe oferty i blokuj te, które naruszają regulamin."
        }
        actions={
          isAdmin ? (
            <span className="admin-badge">
              <Icon name="shield" size={15} />
              Pełny dostęp
            </span>
          ) : undefined
        }
      />

      <div className="tabs">
        {visible.map(([key, label, count]) => (
          <button
            key={key}
            className={tab === key ? "current" : ""}
            onClick={() => navigate(`admin/${key}`)}
          >
            {label}
            {count !== null && <b>{count}</b>}
          </button>
        ))}
      </div>

      {tab === "overview" && (
        <>
          <div className="stats-grid">
            <Stat
              icon="wallet"
              tone="green"
              label="Wartość rezerwacji (GMV)"
              value={money(gmv)}
              hint={`Przychód platformy ≈ ${money(revenue)}`}
            />
            <Stat
              icon="users"
              tone="blue"
              label="Użytkownicy"
              value={platformUsers.length}
              hint={`${platformUsers.filter((u) => u.status === "unverified").length} do weryfikacji`}
            />
            <Stat
              icon="building"
              tone="coral"
              label="Aktywne oferty"
              value={listings.filter((l) => l.status === "active").length}
              hint={`${reviewQueue.length} w kolejce moderacji`}
            />
            <Stat
              icon="flag"
              tone="amber"
              label="Otwarte zgłoszenia"
              value={tickets.filter((t) => t.status !== "Rozwiązane").length}
            />
          </div>
          {platform.maintenance && (
            <div className="callout warning">
              <Icon name="alert" size={18} />
              <span>
                Baner prac serwisowych jest włączony i widoczny dla wszystkich użytkowników.
              </span>
            </div>
          )}
          <div className="admin-grid">
            <section className="panel">
              <div className="panel-head">
                <h2>Wymaga uwagi</h2>
              </div>
              <div className="attention-list">
                <button onClick={() => navigate("admin/moderation")}>
                  <span className="stat-icon coral">
                    <Icon name="eye" size={16} />
                  </span>
                  <span>
                    <strong>{reviewQueue.length} ofert czeka na weryfikację</strong>
                    <small>{reviewQueue[0]?.title ?? "Kolejka jest pusta"}</small>
                  </span>
                  <Icon name="right" size={16} />
                </button>
                <button
                  onClick={() => {
                    setUserFilter("unverified");
                    navigate("admin/users");
                  }}
                >
                  <span className="stat-icon amber">
                    <Icon name="user" size={16} />
                  </span>
                  <span>
                    <strong>
                      {platformUsers.filter((u) => u.status === "unverified").length} kont bez
                      weryfikacji
                    </strong>
                    <small>Hotele i gospodarze bez potwierdzonych dokumentów</small>
                  </span>
                  <Icon name="right" size={16} />
                </button>
                <button onClick={() => navigate("reports")}>
                  <span className="stat-icon blue">
                    <Icon name="flag" size={16} />
                  </span>
                  <span>
                    <strong>
                      {tickets.filter((t) => t.status === "Otwarte").length} nowych zgłoszeń
                    </strong>
                    <small>Problemy zgłoszone przez gości i gospodarzy</small>
                  </span>
                  <Icon name="right" size={16} />
                </button>
                <button onClick={() => navigate("team")}>
                  <span className="stat-icon green">
                    <Icon name="mail" size={16} />
                  </span>
                  <span>
                    <strong>
                      {staff.filter((m) => m.status === "invited").length} zaproszeń bez odpowiedzi
                    </strong>
                    <small>Pracownicy, którzy nie aktywowali konta</small>
                  </span>
                  <Icon name="right" size={16} />
                </button>
              </div>
            </section>
            <section className="panel">
              <div className="panel-head">
                <h2>Ostatnie zdarzenia</h2>
                <button className="text-link" onClick={() => navigate("admin/audit")}>
                  Wszystkie
                </button>
              </div>
              <AuditList entries={audit.slice(0, 6)} compact />
            </section>
            <section className="panel">
              <div className="panel-head">
                <h2>Konfiguracja</h2>
                <button className="text-link" onClick={() => navigate("admin/platform")}>
                  Zmień
                </button>
              </div>
              <dl className="config-list">
                <div>
                  <dt>Prowizja gospodarza</dt>
                  <dd>{platform.commission}%</dd>
                </div>
                <div>
                  <dt>Opłata serwisowa gościa</dt>
                  <dd>{platform.guestFee}%</dd>
                </div>
                <div>
                  <dt>Minimalna cena za noc</dt>
                  <dd>{money(platform.minPrice)}</dd>
                </div>
                <div>
                  <dt>Moderacja nowych ofert</dt>
                  <dd>{platform.reviewNewListings ? "Włączona" : "Wyłączona"}</dd>
                </div>
                <div>
                  <dt>AI Vibe Search</dt>
                  <dd>{platform.aiVibe ? "Włączony" : "Wyłączony"}</dd>
                </div>
              </dl>
            </section>
            <section className="panel">
              <div className="panel-head">
                <h2>Role w zespole</h2>
                <button className="text-link" onClick={() => navigate("team/roles")}>
                  Zarządzaj
                </button>
              </div>
              <div className="role-bars">
                {roles.map((r) => {
                  const n = staff.filter((m) => m.roleId === r.id).length;
                  return (
                    <div key={r.id}>
                      <RoleBadge role={r} />
                      <span className="bar">
                        <i
                          className={`tone-${r.color}`}
                          style={{ width: `${(n / Math.max(1, staff.length)) * 100}%` }}
                        />
                      </span>
                      <b>{n}</b>
                    </div>
                  );
                })}
              </div>
            </section>
          </div>
        </>
      )}

      {tab === "moderation" && (
        <section className="panel">
          <div className="panel-head">
            <div className="segmented small">
              {(
                [
                  ["review", "Do weryfikacji"],
                  ["active", "Opublikowane"],
                  ["blocked", "Zablokowane"],
                ] as const
              ).map(([k, label]) => (
                <button
                  key={k}
                  className={modFilter === k ? "current" : ""}
                  onClick={() => setModFilter(k)}
                >
                  {label} ({listings.filter((l) => l.status === k).length})
                </button>
              ))}
            </div>
            <span className="muted small">
              {platform.reviewNewListings
                ? "Nowe oferty trafiają do weryfikacji"
                : "Moderacja wstępna wyłączona"}
            </span>
          </div>
          {modList.length === 0 ? (
            <Empty
              icon="check"
              title={
                modFilter === "review"
                  ? "Kolejka moderacji jest pusta"
                  : "Brak ofert w tym statusie"
              }
              text={
                modFilter === "review"
                  ? "Nowe oferty pojawią się tutaj przed publikacją."
                  : undefined
              }
            />
          ) : (
            <div className="mod-list">
              {modList.map((l) => (
                <article key={l.id} className="mod-card">
                  <img src={l.images[0]} alt="" />
                  <div className="mod-info">
                    <strong>{l.title}</strong>
                    <small>
                      <Icon name="pin" size={12} />
                      {l.location} · {l.kind} · {money(l.price)}/noc
                    </small>
                    <small>
                      <Icon name="user" size={12} />
                      {l.host} · {l.images.length} zdjęć · {l.amenities.length} udogodnień
                    </small>
                    <div className="mod-checks">
                      <span className={l.images.length >= 3 ? "ok" : "bad"}>
                        <Icon name={l.images.length >= 3 ? "check" : "alert"} size={12} />
                        Zdjęcia
                      </span>
                      <span className={l.description.length >= 40 ? "ok" : "bad"}>
                        <Icon name={l.description.length >= 40 ? "check" : "alert"} size={12} />
                        Opis
                      </span>
                      <span className={l.price >= platform.minPrice ? "ok" : "bad"}>
                        <Icon name={l.price >= platform.minPrice ? "check" : "alert"} size={12} />
                        Cena
                      </span>
                    </div>
                  </div>
                  <div className="mod-actions">
                    <button
                      className="ghost-button small"
                      onClick={() => navigate(`listing/${l.id}`)}
                    >
                      <Icon name="eye" size={14} />
                      Podgląd
                    </button>
                    {l.status === "review" && (
                      <>
                        <button
                          className="ghost-button small danger"
                          onClick={() => {
                            setRejecting(l);
                            setReason("");
                          }}
                        >
                          Odrzuć
                        </button>
                        <button className="primary-button small" onClick={() => approve(l)}>
                          <Icon name="check" size={14} />
                          Zatwierdź
                        </button>
                      </>
                    )}
                    {l.status === "active" && (
                      <button
                        className="ghost-button small danger"
                        onClick={() => {
                          setListing(l, "blocked", "zablokował(a) ofertę", "coral");
                          toast("Oferta zablokowana i ukryta", "info");
                        }}
                      >
                        <Icon name="lock" size={14} />
                        Zablokuj
                      </button>
                    )}
                    {l.status === "blocked" && (
                      <button
                        className="primary-button small"
                        onClick={() => {
                          setListing(l, "active", "odblokował(a) ofertę", "green");
                          toast("Oferta przywrócona");
                        }}
                      >
                        <Icon name="play" size={14} />
                        Przywróć
                      </button>
                    )}
                  </div>
                </article>
              ))}
            </div>
          )}
        </section>
      )}

      {tab === "users" && (
        <section className="panel">
          <div className="panel-head team-toolbar">
            <label className="inbox-search">
              <Icon name="search" size={16} />
              <input
                value={userQuery}
                onChange={(e) => setUserQuery(e.target.value)}
                placeholder="Szukaj użytkownika"
              />
            </label>
            <div className="segmented small">
              {(
                [
                  ["all", "Wszyscy"],
                  ["active", "Aktywni"],
                  ["unverified", "Do weryfikacji"],
                  ["blocked", "Zablokowani"],
                ] as const
              ).map(([k, label]) => (
                <button
                  key={k}
                  className={userFilter === k ? "current" : ""}
                  onClick={() => setUserFilter(k)}
                >
                  {label}
                </button>
              ))}
            </div>
          </div>
          {users.length === 0 ? (
            <Empty icon="users" title="Brak użytkowników" />
          ) : (
            <div className="table users-table">
              <div className="table-row head">
                <span>Użytkownik</span>
                <span>Typ</span>
                <span>Aktywność</span>
                <span>Zgłoszenia</span>
                <span>Status</span>
                <span />
              </div>
              {users.map((u) => (
                <div className="table-row" key={u.id}>
                  <span className="person">
                    <span className="avatar sm">{u.initials}</span>
                    <span>
                      <strong>{u.name}</strong>
                      <small>
                        {u.email} · od {formatDate(u.joinedAt, { month: "short", year: "numeric" })}
                      </small>
                    </span>
                  </span>
                  <span>{u.type}</span>
                  <span className="muted">
                    {u.type === "Gość" ? `${u.bookings} rezerwacji` : `${u.listings} ofert`}
                  </span>
                  <span>
                    {u.reports ? (
                      <span className="pill red">{u.reports}</span>
                    ) : (
                      <span className="muted">—</span>
                    )}
                  </span>
                  <span>
                    <span className={`pill ${userStatus[u.status].tone}`}>
                      <i />
                      {userStatus[u.status].label}
                    </span>
                  </span>
                  <span className="row-actions">
                    {u.status === "unverified" && (
                      <button
                        className="icon-only bordered"
                        aria-label="Zweryfikuj"
                        title="Zweryfikuj"
                        onClick={() => setUser(u, "active", "zweryfikował(a) konto", "green")}
                      >
                        <Icon name="check" size={14} />
                      </button>
                    )}
                    {u.status === "blocked" ? (
                      <button
                        className="icon-only bordered"
                        aria-label="Odblokuj"
                        title="Odblokuj"
                        onClick={() => setUser(u, "active", "odblokował(a) konto", "green")}
                      >
                        <Icon name="play" size={14} />
                      </button>
                    ) : (
                      <button
                        className="icon-only bordered danger"
                        aria-label="Zablokuj"
                        title="Zablokuj"
                        onClick={() => setBlockUser(u)}
                      >
                        <Icon name="lock" size={14} />
                      </button>
                    )}
                  </span>
                </div>
              ))}
            </div>
          )}
        </section>
      )}

      {tab === "staff" && (
        <section className="panel">
          <div className="panel-head">
            <h2>Pracownicy i ich uprawnienia</h2>
            <div className="row-actions">
              <button className="ghost-button small" onClick={() => navigate("team/roles")}>
                <Icon name="shield" size={14} />
                Edytuj role
              </button>
              <button className="primary-button small" onClick={() => navigate("team")}>
                <Icon name="plus" size={14} />
                Zaproś
              </button>
            </div>
          </div>
          <div className="staff-cards">
            {staff.map((m) => {
              const role = roles.find((r) => r.id === m.roleId);
              return (
                <button key={m.id} className="staff-card" onClick={() => navigate(`staff/${m.id}`)}>
                  <span className={`avatar tone-${role?.color ?? "gray"}`}>{m.initials}</span>
                  <strong>
                    {m.name}
                    {m.owner && <Icon name="crown" size={12} className="owner-crown" />}
                  </strong>
                  <small>{m.title || "Brak tytułu"}</small>
                  <RoleBadge role={role} />
                  <span className="staff-card-foot">
                    <span className={`pill ${staffStatus[m.status].tone}`}>
                      <i />
                      {staffStatus[m.status].label}
                    </span>
                    <span className="muted small">{role?.permissions.length ?? 0} uprawnień</span>
                  </span>
                </button>
              );
            })}
          </div>
        </section>
      )}

      {tab === "audit" && (
        <section className="panel">
          <div className="panel-head team-toolbar">
            <label className="inbox-search">
              <Icon name="search" size={16} />
              <input
                value={auditQuery}
                onChange={(e) => setAuditQuery(e.target.value)}
                placeholder="Szukaj w dzienniku"
              />
            </label>
            <button className="ghost-button small" onClick={exportAudit}>
              <Icon name="download" size={14} />
              Eksport CSV
            </button>
          </div>
          {auditRows.length === 0 ? (
            <Empty icon="list" title="Brak zdarzeń" />
          ) : (
            <AuditList entries={auditRows} />
          )}
        </section>
      )}

      {tab === "platform" && (
        <>
          <section className="panel">
            <div className="panel-head">
              <h2>Opłaty i ceny</h2>
            </div>
            <div className="form-grid three">
              <label className="field">
                <span>Prowizja gospodarza (%)</span>
                <input
                  type="number"
                  min={0}
                  max={30}
                  step={0.5}
                  value={draft.commission}
                  onChange={(e) => setDraft({ ...draft, commission: Number(e.target.value) })}
                />
              </label>
              <label className="field">
                <span>Opłata serwisowa gościa (%)</span>
                <input
                  type="number"
                  min={0}
                  max={25}
                  step={0.5}
                  value={draft.guestFee}
                  onChange={(e) => setDraft({ ...draft, guestFee: Number(e.target.value) })}
                />
              </label>
              <label className="field">
                <span>Minimalna cena za noc (zł)</span>
                <input
                  type="number"
                  min={1}
                  value={draft.minPrice}
                  onChange={(e) => setDraft({ ...draft, minPrice: Number(e.target.value) })}
                />
              </label>
            </div>
            <p className="muted small">
              Przykład: nocleg za {money(400)} → gość płaci{" "}
              {money(400 * (1 + draft.guestFee / 100))}, gospodarz otrzymuje{" "}
              {money(400 * (1 - draft.commission / 100))}.
            </p>
          </section>
          <section className="panel">
            <div className="panel-head">
              <h2>Funkcje platformy</h2>
            </div>
            {(
              [
                [
                  "reviewNewListings",
                  "Moderacja nowych ofert",
                  "Nowe oferty trafiają do kolejki weryfikacji przed publikacją",
                ],
                ["aiVibe", "AI Vibe Search", "Wyszukiwanie po klimacie na stronie głównej"],
                [
                  "maintenance",
                  "Baner prac serwisowych",
                  "Komunikat wyświetlany wszystkim użytkownikom nad nagłówkiem",
                ],
              ] as const
            ).map(([k, label, text]) => (
              <div className="setting-row" key={k}>
                <span>
                  <strong>{label}</strong>
                  <small>{text}</small>
                </span>
                <Switch
                  label={label}
                  checked={draft[k]}
                  onChange={(v) => setDraft({ ...draft, [k]: v })}
                />
              </div>
            ))}
            {draft.maintenance && (
              <label className="field">
                <span>Treść banera</span>
                <textarea
                  rows={2}
                  value={draft.maintenanceText}
                  onChange={(e) => setDraft({ ...draft, maintenanceText: e.target.value })}
                />
              </label>
            )}
          </section>
          <div className="sticky-save">
            <span className="muted small">
              {platformDirty ? "Masz niezapisane zmiany" : "Wszystkie zmiany zapisane"}
            </span>
            <button
              className="ghost-button"
              disabled={!platformDirty}
              onClick={() => setDraft(platform)}
            >
              Odrzuć
            </button>
            <button className="primary-button" disabled={!platformDirty} onClick={savePlatform}>
              Zapisz ustawienia
            </button>
          </div>
          <section className="panel danger-zone">
            <div className="panel-head">
              <h2>Dane demonstracyjne</h2>
            </div>
            <div className="setting-row">
              <span>
                <strong>Przywróć stan początkowy</strong>
                <small>
                  Usuwa wszystkie lokalne zmiany: rezerwacje, oferty, zespół, role i ustawienia.
                </small>
              </span>
              <button className="ghost-button danger" onClick={() => setResetOpen(true)}>
                Resetuj
              </button>
            </div>
          </section>
        </>
      )}

      {rejecting && (
        <Modal title="Odrzuć ofertę" onClose={() => setRejecting(null)} size="sm">
          <p className="modal-text">
            „{rejecting.title}” wróci do szkiców gospodarza wraz z informacją o powodzie.
          </p>
          <div className="title-options">
            {[
              "Niewystarczające zdjęcia",
              "Niepełny opis",
              "Podejrzana cena",
              "Niezgodność z regulaminem",
            ].map((r) => (
              <button
                key={r}
                className={reason === r ? "selected" : ""}
                onClick={() => setReason(r)}
              >
                {r}
              </button>
            ))}
          </div>
          <label className="field">
            <span>Powód</span>
            <textarea
              rows={2}
              value={reason}
              onChange={(e) => setReason(e.target.value)}
              placeholder="Opisz, co należy poprawić"
            />
          </label>
          <div className="modal-actions">
            <button className="ghost-button" onClick={() => setRejecting(null)}>
              Anuluj
            </button>
            <button
              className="danger-button"
              disabled={reason.trim().length < 3}
              onClick={() => {
                setListing(rejecting, "draft", "odrzucił(a) ofertę", "coral");
                if (rejecting.ownedByMe)
                  notify({
                    icon: "alert",
                    tone: "amber",
                    link: `add-property/${rejecting.id}`,
                    title: "Oferta wymaga poprawek",
                    text: `„${rejecting.title}”: ${reason.trim()}`,
                  });
                toast("Oferta odrzucona – gospodarz otrzymał powiadomienie", "info");
                setRejecting(null);
              }}
            >
              Odrzuć ofertę
            </button>
          </div>
        </Modal>
      )}

      {blockUser && (
        <Confirm
          title={`Zablokować ${blockUser.name}?`}
          danger
          confirmLabel="Zablokuj konto"
          onClose={() => setBlockUser(null)}
          onConfirm={() => setUser(blockUser, "blocked", "zablokował(a) konto", "coral")}
          text="Użytkownik nie będzie mógł się logować, rezerwować ani publikować ofert. Możesz to cofnąć w każdej chwili."
        />
      )}

      {resetOpen && (
        <Confirm
          title="Zresetować dane demonstracyjne?"
          danger
          confirmLabel="Resetuj wszystko"
          onClose={() => setResetOpen(false)}
          onConfirm={() => {
            reset();
            navigate("");
          }}
          text="Wszystkie lokalne zmiany zostaną usunięte z tej przeglądarki."
        />
      )}
    </AccountShell>
  );
}

const platformLabels: Record<keyof Platform, string> = {
  commission: "prowizja",
  guestFee: "opłata gościa",
  reviewNewListings: "moderacja",
  aiVibe: "AI Vibe",
  maintenance: "baner serwisowy",
  maintenanceText: "treść banera",
  minPrice: "minimalna cena",
};

function AuditList({
  entries,
  compact,
}: {
  entries: {
    id: string;
    actor: string;
    action: string;
    target: string;
    time: string;
    tone: string;
  }[];
  compact?: boolean;
}) {
  return (
    <ul className={`audit-list ${compact ? "compact" : ""}`}>
      {entries.map((a) => (
        <li key={a.id}>
          <i className={`tone-${a.tone}`} />
          <span>
            <strong>{a.actor}</strong> {a.action} <b>{a.target}</b>
            <small>{a.time}</small>
          </span>
        </li>
      ))}
    </ul>
  );
}
