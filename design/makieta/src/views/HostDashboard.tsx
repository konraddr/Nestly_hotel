import { useState } from "react";
import {
  formatDate,
  formatRange,
  guestsLabel,
  isoDay,
  Listing,
  ListingStatus,
  money,
  nightsBetween,
} from "../data";
import { Icon } from "../icons";
import { navigate, Route } from "../router";
import { useStore } from "../store";
import {
  AccountShell,
  BookingStatus,
  Confirm,
  Empty,
  PageTitle,
  PaymentStatus,
  Stat,
} from "../components/ui";

const statusLabel: Record<ListingStatus, string> = {
  active: "Aktywny",
  paused: "Wstrzymany",
  draft: "Szkic",
  review: "W weryfikacji",
  blocked: "Zablokowany",
};
const months = ["Lut", "Mar", "Kwi", "Maj", "Cze"];
const pastRevenue = [4200, 5100, 5900, 6600, 7050];

export function HostDashboard({ route }: { route: Route }) {
  const { listings, bookings, update, toast, notify, openConversation, can, scopedListingIds, actor, log } = useStore();
  const [filter, setFilter] = useState<"all" | ListingStatus>("all");
  const [editingPrice, setEditingPrice] = useState<number | null>(null);
  const [priceDraft, setPriceDraft] = useState(0);
  const [deleteId, setDeleteId] = useState<number | null>(null);
  const today = isoDay(0);

  const mine = listings.filter((l) => l.ownedByMe && scopedListingIds.has(l.id));
  const canManageBookings = can("bookings.manage");
  const canEdit = can("listings.edit");
  const canPublish = can("listings.publish");
  const mineIds = new Set(mine.map((l) => l.id));
  const hostBookings = bookings.filter((b) => b.side === "host" && mineIds.has(b.listingId));
  const active = hostBookings.filter((b) => b.status !== "cancelled");
  const revenue = active.filter((b) => b.paid).reduce((s, b) => s + b.total * 0.97, 0);
  const requests = hostBookings.filter((b) => b.status === "pending");
  const upcoming = active
    .filter((b) => b.status === "confirmed" && b.checkIn >= today)
    .sort((a, b) => a.checkIn.localeCompare(b.checkIn))
    .slice(0, 4);
  const avgOccupancy = Math.round(
    mine.filter((l) => l.status === "active").reduce((s, l) => s + l.occupancy, 0) /
      Math.max(1, mine.filter((l) => l.status === "active").length),
  );
  const rated = mine.filter((l) => l.reviews > 0);
  const avgRating = rated.reduce((s, l) => s + l.rating, 0) / Math.max(1, rated.length);
  const chart = [...pastRevenue, Math.round(revenue)];
  const growth = Math.round(((revenue - pastRevenue[4]) / pastRevenue[4]) * 100);
  const max = Math.max(...chart);
  const shown = mine.filter((l) => filter === "all" || l.status === filter);

  const setListing = (id: number, patch: Partial<Listing>) =>
    update((s) => ({
      ...s,
      listings: s.listings.map((l) => (l.id === id ? { ...l, ...patch } : l)),
    }));

  function respond(id: string, accept: boolean) {
    const b = hostBookings.find((x) => x.id === id)!;
    update((s) => ({
      ...s,
      bookings: s.bookings.map((x) =>
        x.id === id ? { ...x, status: accept ? "confirmed" : "cancelled" } : x,
      ),
    }));
    toast(
      accept ? `Zaakceptowano rezerwację ${b.guestName}` : `Odrzucono prośbę ${b.guestName}`,
      accept ? "success" : "info",
    );
    if (accept)
      notify({
        icon: "calendar",
        tone: "green",
        title: "Rezerwacja zaakceptowana",
        text: `${b.guestName}, ${formatRange(b.checkIn, b.checkOut)}`,
        link: "host",
      });
  }

  function savePrice(id: number) {
    if (priceDraft < 50) return toast("Minimalna cena to 50 zł", "error");
    setListing(id, { price: priceDraft });
    setEditingPrice(null);
    toast("Cena została zaktualizowana");
  }

  return (
    <AccountShell route={route}>
      <PageTitle
        eyebrow="Panel gospodarza"
        title="Moje obiekty"
        text="Zarządzaj ofertami, rezerwacjami i przychodami."
        actions={
          <>
            <button className="ghost-button" onClick={() => navigate("reports")}>
              <Icon name="chart" size={16} />
              Raporty
            </button>
            <button className="primary-button" disabled={!canEdit} title={canEdit ? undefined : "Brak uprawnień"} onClick={() => navigate("add-property")}>
              <Icon name="plus" size={16} />
              Dodaj obiekt
            </button>
          </>
        }
      />

      {actor.properties.length > 0 && (
        <div className="callout info">
          <Icon name="info" size={18} />
          <span>
            Jako <strong>{actor.title}</strong> widzisz tylko przypisane obiekty ({actor.properties.length}). Zakres
            dostępu ustala administrator w profilu pracownika.
          </span>
        </div>
      )}
      <div className="stats-grid">
        <Stat
          icon="wallet"
          tone="green"
          label="Przychód netto (bieżący miesiąc)"
          value={money(revenue)}
          hint={
            <span className={growth >= 0 ? "up" : "down"}>
              <Icon name="trend" size={13} />
              {growth >= 0 ? "+" : ""}
              {growth}% m/m
            </span>
          }
        />
        <Stat
          icon="chart"
          tone="blue"
          label="Średnie obłożenie"
          value={`${avgOccupancy}%`}
          hint="Rynek w okolicy: 74%"
        />
        <Stat
          icon="calendar"
          tone="amber"
          label="Nadchodzące zameldowania"
          value={upcoming.length}
          hint={`${requests.length} oczekujące prośby`}
        />
        <Stat
          icon="star"
          tone="coral"
          label="Średnia ocena"
          value={avgRating.toFixed(2).replace(".", ",")}
          hint={`${rated.reduce((s, l) => s + l.reviews, 0)} opinii`}
        />
      </div>

      <div className="dashboard-row">
        <section className="panel chart-panel">
          <div className="panel-head">
            <h2>Przychody</h2>
            <span className="muted small">Ostatnie 6 miesięcy</span>
          </div>
          <div className="bar-chart">
            {chart.map((v, i) => (
              <div key={i} className={i === chart.length - 1 ? "current" : ""}>
                <span className="bar-value">{(v / 1000).toFixed(1).replace(".", ",")}k</span>
                <i style={{ height: `${(v / max) * 100}%` }} />
                <small>{i === chart.length - 1 ? "Ten mies." : months[i]}</small>
              </div>
            ))}
          </div>
        </section>

        <section className="panel">
          <div className="panel-head">
            <h2>Prośby o rezerwację</h2>
            {requests.length > 0 && <span className="pill amber">{requests.length} nowe</span>}
          </div>
          {requests.length === 0 ? (
            <p className="panel-empty">
              <Icon name="check" size={16} />
              Wszystkie prośby obsłużone
            </p>
          ) : (
            <div className="request-list">
              {requests.map((b) => {
                const l = listings.find((x) => x.id === b.listingId);
                return (
                  <div className="request" key={b.id}>
                    <span className="avatar">{b.guestInitials}</span>
                    <div>
                      <strong>{b.guestName}</strong>
                      <small>
                        {l?.title} · {formatRange(b.checkIn, b.checkOut)} · {guestsLabel(b.guests)}
                      </small>
                      <b>{money(b.total)}</b>
                    </div>
                    <div className="request-actions">
                      <button
                        className="icon-only bordered"
                        aria-label="Odrzuć"
                        disabled={!canManageBookings}
                        title={canManageBookings ? "Odrzuć" : "Brak uprawnień"}
                        onClick={() => respond(b.id, false)}
                      >
                        <Icon name="close" size={15} />
                      </button>
                      <button className="primary-button small" disabled={!canManageBookings} title={canManageBookings ? undefined : "Brak uprawnień: Akceptowanie i anulowanie"} onClick={() => respond(b.id, true)}>
                        <Icon name="check" size={14} />
                        Akceptuj
                      </button>
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </section>
      </div>

      <section className="panel">
        <div className="panel-head">
          <h2>Najbliższe zameldowania</h2>
          <button className="text-link" onClick={() => navigate("unpaid")}>
            Płatności <Icon name="arrowRight" size={14} />
          </button>
        </div>
        {upcoming.length === 0 ? (
          <p className="panel-empty">Brak zaplanowanych zameldowań</p>
        ) : (
          <div className="table">
            <div className="table-row head">
              <span>Gość</span>
              <span>Obiekt</span>
              <span>Pobyt</span>
              <span>Status</span>
              <span>Płatność</span>
              <span />
            </div>
            {upcoming.map((b) => {
              const l = listings.find((x) => x.id === b.listingId)!;
              return (
                <div className="table-row" key={b.id}>
                  <span className="person">
                    <span className="avatar sm">{b.guestInitials}</span>
                    <span>
                      <strong>{b.guestName}</strong>
                      <small>{guestsLabel(b.guests)}</small>
                    </span>
                  </span>
                  <span className="truncate">{l.title}</span>
                  <span>
                    {formatDate(b.checkIn)} – {formatDate(b.checkOut)}
                    <small>{nightsBetween(b.checkIn, b.checkOut)} n.</small>
                  </span>
                  <span>
                    <BookingStatus status={b.status} />
                  </span>
                  <span>
                    <PaymentStatus booking={b} />
                  </span>
                  <span className="row-actions">
                    <button
                      className="icon-only bordered"
                      aria-label="Napisz do gościa"
                      onClick={() => {
                        navigate(
                          `inbox/${openConversation(l, b.id, { name: b.guestName, initials: b.guestInitials, role: "Gość" })}`,
                        );
                      }}
                    >
                      <Icon name="chat" size={15} />
                    </button>
                  </span>
                </div>
              );
            })}
          </div>
        )}
      </section>

      <section className="panel">
        <div className="panel-head">
          <h2>
            Oferty <span className="muted">({mine.length})</span>
          </h2>
          <div className="segmented">
            {(["all", "active", "review", "paused", "draft"] as const).map((f) => (
              <button
                key={f}
                className={filter === f ? "current" : ""}
                onClick={() => setFilter(f)}
              >
                {f === "all" ? "Wszystkie" : statusLabel[f]}
              </button>
            ))}
          </div>
        </div>
        {shown.length === 0 ? (
          <Empty
            icon="home"
            title="Brak ofert w tej kategorii"
            action={<button onClick={() => navigate("add-property")}>Dodaj obiekt</button>}
          />
        ) : (
          <div className="property-list">
            {shown.map((l) => (
              <article className="property-row" key={l.id}>
                <img src={l.images[0] || ""} alt="" />
                <div className="property-info">
                  <div className="property-title">
                    <h3>{l.title}</h3>
                    <span
                      className={`pill ${l.status === "active" ? "green" : l.status === "paused" ? "amber" : l.status === "review" ? "blue" : l.status === "blocked" ? "red" : "gray"}`}
                    >
                      <i />
                      {statusLabel[l.status]}
                    </span>
                  </div>
                  <p className="muted small">
                    <Icon name="pin" size={13} />
                    {l.location} · {l.type}
                  </p>
                  <div className="property-metrics">
                    <span>
                      <small>Obłożenie</small>
                      <span className="meter">
                        <i style={{ width: `${l.occupancy}%` }} />
                      </span>
                      <b>{l.occupancy}%</b>
                    </span>
                    <span>
                      <small>Ocena</small>
                      <b>
                        <Icon name="star" size={12} className="star" />
                        {l.reviews ? l.rating.toFixed(2).replace(".", ",") : "–"}
                      </b>
                    </span>
                    <span>
                      <small>Wyświetlenia</small>
                      <b>{l.views.toLocaleString("pl-PL")}</b>
                    </span>
                  </div>
                </div>
                <div className="property-price">
                  <small>Cena za noc</small>
                  {editingPrice === l.id ? (
                    <form
                      className="price-edit"
                      onSubmit={(e) => {
                        e.preventDefault();
                        savePrice(l.id);
                      }}
                    >
                      <input
                        type="number"
                        autoFocus
                        value={priceDraft}
                        onChange={(e) => setPriceDraft(Number(e.target.value))}
                        aria-label="Nowa cena"
                      />
                      <span>zł</span>
                      <button className="icon-only bordered" aria-label="Zapisz">
                        <Icon name="check" size={14} />
                      </button>
                    </form>
                  ) : (
                    <button
                      className="price-value"
                      disabled={!canEdit}
                      onClick={() => {
                        setEditingPrice(l.id);
                        setPriceDraft(l.price);
                      }}
                    >
                      {l.price} zł
                      <Icon name="edit" size={13} />
                    </button>
                  )}
                </div>
                <div className="property-actions">
                  <button
                    className="icon-only bordered"
                    title="Podgląd"
                    aria-label="Podgląd"
                    onClick={() => navigate(`listing/${l.id}`)}
                  >
                    <Icon name="eye" size={15} />
                  </button>
                  <button
                    className="icon-only bordered"
                    title={canEdit ? "Edytuj" : "Brak uprawnień"}
                    aria-label="Edytuj"
                    disabled={!canEdit}
                    onClick={() => navigate(`add-property/${l.id}`)}
                  >
                    <Icon name="edit" size={15} />
                  </button>
                  {(l.status === "active" || l.status === "paused") && (
                    <button
                      className="icon-only bordered"
                      title={l.status === "active" ? "Wstrzymaj" : "Wznów"}
                      aria-label={l.status === "active" ? "Wstrzymaj" : "Wznów"}
                      disabled={!canPublish}
                      onClick={() => {
                        setListing(l.id, { status: l.status === "active" ? "paused" : "active" });
                        log(l.status === "active" ? "wstrzymał(a) ofertę" : "wznowił(a) ofertę", l.title, "amber");
                        toast(
                          l.status === "active"
                            ? "Oferta wstrzymana – nie jest widoczna w wyszukiwarce"
                            : "Oferta ponownie aktywna",
                          "info",
                        );
                      }}
                    >
                      <Icon name={l.status === "active" ? "pause" : "play"} size={15} />
                    </button>
                  )}
                  {l.status === "draft" && (
                    <button
                      className="primary-button small"
                      disabled={!canEdit}
                      onClick={() => navigate(`add-property/${l.id}`)}
                    >
                      Dokończ
                    </button>
                  )}
                  <button
                    className="icon-only bordered danger"
                    title={canPublish ? "Usuń" : "Brak uprawnień"}
                    aria-label="Usuń"
                    disabled={!canPublish}
                    onClick={() => setDeleteId(l.id)}
                  >
                    <Icon name="trash" size={15} />
                  </button>
                </div>
              </article>
            ))}
          </div>
        )}
      </section>

      {deleteId !== null && (
        <Confirm
          title="Usunąć ofertę?"
          danger
          confirmLabel="Usuń ofertę"
          onClose={() => setDeleteId(null)}
          onConfirm={() => {
            const removed = listings.find((l) => l.id === deleteId);
            update((s) => ({ ...s, listings: s.listings.filter((l) => l.id !== deleteId) }));
            log("usunął(a) ofertę", removed?.title ?? "", "coral");
            toast("Oferta została usunięta", "info");
          }}
          text="Oferta zniknie z wyszukiwarki, a historia rezerwacji zostanie zachowana w raportach. Tej operacji nie można cofnąć."
        />
      )}
    </AccountShell>
  );
}
