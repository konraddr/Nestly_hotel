import { useState } from "react";
import {
  Booking,
  formatDate,
  formatRange,
  guestsLabel,
  isoDay,
  money,
  nightsBetween,
  nightsLabel,
} from "../data";
import { Icon } from "../icons";
import { navigate, Route } from "../router";
import { useStore } from "../store";
import {
  AccountShell,
  BookingStatus,
  Confirm,
  Empty,
  Modal,
  PageTitle,
  PaymentStatus,
} from "../components/ui";

type Tab = "upcoming" | "past" | "cancelled";

export function downloadFile(name: string, content: string, type = "text/plain") {
  const url = URL.createObjectURL(new Blob([content], { type: `${type};charset=utf-8` }));
  const a = document.createElement("a");
  a.href = url;
  a.download = name;
  a.click();
  URL.revokeObjectURL(url);
}

export function Trips({ route }: { route: Route }) {
  const { bookings, listingById, update, toast, notify, openConversation, settings } = useStore();
  const [tab, setTab] = useState<Tab>("upcoming");
  const [expanded, setExpanded] = useState<string | null>(null);
  const [cancelId, setCancelId] = useState<string | null>(null);
  const [payId, setPayId] = useState<string | null>(null);
  const [reviewId, setReviewId] = useState<string | null>(null);
  const [stars, setStars] = useState(5);
  const [reviewText, setReviewText] = useState("");
  const today = isoDay(0);

  const mine = bookings.filter((b) => b.side === "guest");
  const groups: Record<Tab, Booking[]> = {
    upcoming: mine
      .filter((b) => (b.status === "confirmed" || b.status === "pending") && b.checkOut >= today)
      .sort((a, b) => a.checkIn.localeCompare(b.checkIn)),
    past: mine.filter(
      (b) => b.status === "completed" || (b.status !== "cancelled" && b.checkOut < today),
    ),
    cancelled: mine.filter((b) => b.status === "cancelled"),
  };
  const list = groups[tab];
  const next = groups.upcoming[0];
  const unpaid = groups.upcoming.filter((b) => !b.paid);

  const setBooking = (id: string, patch: Partial<Booking>) =>
    update((s) => ({
      ...s,
      bookings: s.bookings.map((b) => (b.id === id ? { ...b, ...patch } : b)),
    }));

  function receipt(b: Booking) {
    const l = listingById(b.listingId);
    downloadFile(
      `potwierdzenie-${b.id}.txt`,
      [
        "NESTLY – POTWIERDZENIE REZERWACJI",
        "",
        `Numer: ${b.id}`,
        `Gość: ${settings.name}`,
        `Obiekt: ${l?.title}`,
        `Adres: ${l?.location}`,
        `Pobyt: ${formatRange(b.checkIn, b.checkOut)} (${nightsLabel(nightsBetween(b.checkIn, b.checkOut))})`,
        `Liczba gości: ${b.guests}`,
        `Kwota: ${money(b.total)}`,
        `Płatność: ${b.paid ? "opłacona" : "oczekuje"}`,
        "",
        "Dziękujemy za rezerwację w Nestly!",
      ].join("\n"),
    );
    toast("Pobrano potwierdzenie rezerwacji");
  }

  return (
    <AccountShell route={route}>
      <PageTitle
        eyebrow="Podróże"
        title="Moje rezerwacje"
        text="Wszystkie Twoje pobyty, płatności i kontakt z gospodarzami w jednym miejscu."
        actions={
          <button className="primary-button" onClick={() => navigate("")}>
            <Icon name="search" size={16} />
            Znajdź nocleg
          </button>
        }
      />

      {next &&
        (() => {
          const l = listingById(next.listingId);
          const days = Math.max(
            0,
            Math.round((new Date(next.checkIn).getTime() - new Date(today).getTime()) / 86400000),
          );
          return (
            l && (
              <section className="next-trip">
                <img src={l.images[0]} alt="" />
                <div>
                  <span className="eyebrow light">
                    Najbliższy wyjazd · za {days} {days === 1 ? "dzień" : "dni"}
                  </span>
                  <h2>{l.title}</h2>
                  <p>
                    <Icon name="calendar" size={15} />
                    {formatRange(next.checkIn, next.checkOut)}
                    <Icon name="pin" size={15} />
                    {l.location}
                  </p>
                  <div className="countdown">
                    {[
                      ["Zameldowanie", "od 15:00"],
                      ["Wymeldowanie", "do 11:00"],
                      ["Kod do skrytki", next.paid ? "4821" : "po płatności"],
                    ].map(([a, b]) => (
                      <div key={a}>
                        <small>{a}</small>
                        <strong>{b}</strong>
                      </div>
                    ))}
                  </div>
                </div>
              </section>
            )
          );
        })()}

      {unpaid.length > 0 && (
        <div className="callout warning">
          <Icon name="alert" size={18} />
          <span>
            <strong>Masz {unpaid.length} nieopłaconą rezerwację.</strong> Opłać ją przed terminem,
            aby uniknąć dodatkowej opłaty lub anulowania.
          </span>
          <button className="small-button" onClick={() => setPayId(unpaid[0].id)}>
            Zapłać teraz
          </button>
        </div>
      )}

      <div className="tabs">
        {(
          [
            ["upcoming", "Nadchodzące"],
            ["past", "Zakończone"],
            ["cancelled", "Anulowane"],
          ] as [Tab, string][]
        ).map(([key, label]) => (
          <button key={key} className={tab === key ? "current" : ""} onClick={() => setTab(key)}>
            {label}
            <b>{groups[key].length}</b>
          </button>
        ))}
      </div>

      <div className="booking-list">
        {list.length === 0 && (
          <Empty
            icon="suitcase"
            title={
              tab === "upcoming"
                ? "Brak zaplanowanych podróży"
                : tab === "past"
                  ? "Brak zakończonych pobytów"
                  : "Brak anulowanych rezerwacji"
            }
            text="Zacznij planować kolejny wyjazd."
            action={<button onClick={() => navigate("")}>Odkrywaj noclegi</button>}
          />
        )}
        {list.map((b) => {
          const l = listingById(b.listingId);
          if (!l) return null;
          const nights = nightsBetween(b.checkIn, b.checkOut);
          const open = expanded === b.id;
          return (
            <article className={`trip-card ${open ? "open" : ""}`} key={b.id}>
              <div className="trip-main">
                <button className="trip-image" onClick={() => navigate(`listing/${l.id}`)}>
                  <img src={l.images[0]} alt={l.title} />
                </button>
                <div className="trip-info">
                  <div className="trip-pills">
                    <BookingStatus status={b.status} />
                    <PaymentStatus booking={b} />
                  </div>
                  <h3>{l.title}</h3>
                  <p className="muted">
                    <Icon name="pin" size={14} />
                    {l.location}
                  </p>
                  <p className="trip-meta">
                    <span>
                      <Icon name="calendar" size={14} />
                      {formatRange(b.checkIn, b.checkOut)}
                    </span>
                    <span>
                      <Icon name="users" size={14} />
                      {guestsLabel(b.guests)}
                    </span>
                    <span>#{b.id}</span>
                  </p>
                </div>
                <div className="trip-side">
                  <strong>{money(b.total)}</strong>
                  <small>{nightsLabel(nights)}</small>
                  <div className="trip-actions">
                    {tab === "upcoming" && !b.paid && (
                      <button className="primary-button small" onClick={() => setPayId(b.id)}>
                        Zapłać
                      </button>
                    )}
                    {tab === "past" && !b.reviewed && (
                      <button
                        className="primary-button small"
                        onClick={() => {
                          setReviewId(b.id);
                          setStars(5);
                          setReviewText("");
                        }}
                      >
                        Wystaw opinię
                      </button>
                    )}
                    {tab !== "upcoming" && (
                      <button
                        className="ghost-button small"
                        onClick={() => navigate(`listing/${l.id}`)}
                      >
                        Zarezerwuj ponownie
                      </button>
                    )}
                    <button
                      className="icon-only bordered"
                      aria-label="Szczegóły"
                      aria-expanded={open}
                      onClick={() => setExpanded(open ? null : b.id)}
                    >
                      <Icon name="chevron" size={16} className={open ? "flip" : ""} />
                    </button>
                  </div>
                </div>
              </div>
              {open && (
                <div className="trip-details">
                  <div>
                    <h4>Szczegóły płatności</h4>
                    <dl className="price-breakdown compact">
                      <div>
                        <dt>
                          {l.price} zł × {nightsLabel(nights)}
                        </dt>
                        <dd>{money(l.price * nights)}</dd>
                      </div>
                      <div>
                        <dt>Opłaty i podatki</dt>
                        <dd>{money(b.total - l.price * nights)}</dd>
                      </div>
                      {b.penalty ? (
                        <div className="alert-row">
                          <dt>Opłata za opóźnienie</dt>
                          <dd>{money(b.penalty)}</dd>
                        </div>
                      ) : null}
                      <div className="total">
                        <dt>Razem</dt>
                        <dd>{money(b.total + (b.penalty ?? 0))}</dd>
                      </div>
                    </dl>
                    {!b.paid && b.dueDate && b.status !== "cancelled" && (
                      <p className="due">
                        Termin płatności:{" "}
                        <strong>{formatDate(b.dueDate, { day: "numeric", month: "long" })}</strong>
                      </p>
                    )}
                  </div>
                  <div>
                    <h4>Gospodarz</h4>
                    <div className="host-chip">
                      <span className="avatar">{l.hostInitials}</span>
                      <div>
                        <strong>{l.host}</strong>
                        <small>Odpowiada w ciągu 1 godz.</small>
                      </div>
                    </div>
                    <p className="muted small">
                      Zasady anulowania: <strong>{l.cancellation}</strong>
                    </p>
                  </div>
                  <div className="detail-buttons">
                    <button
                      className="ghost-button"
                      onClick={() => navigate(`inbox/${openConversation(l, b.id)}`)}
                    >
                      <Icon name="chat" size={16} />
                      Napisz do gospodarza
                    </button>
                    <button className="ghost-button" onClick={() => receipt(b)}>
                      <Icon name="download" size={16} />
                      Pobierz potwierdzenie
                    </button>
                    <button className="ghost-button" onClick={() => navigate("reports")}>
                      <Icon name="flag" size={16} />
                      Zgłoś problem
                    </button>
                    {tab === "upcoming" && (
                      <button className="ghost-button danger" onClick={() => setCancelId(b.id)}>
                        <Icon name="close" size={16} />
                        Anuluj rezerwację
                      </button>
                    )}
                  </div>
                </div>
              )}
            </article>
          );
        })}
      </div>

      {cancelId && (
        <Confirm
          title="Anulować rezerwację?"
          danger
          confirmLabel="Tak, anuluj"
          onClose={() => setCancelId(null)}
          onConfirm={() => {
            const b = bookings.find((x) => x.id === cancelId);
            setBooking(cancelId, { status: "cancelled" });
            notify({
              icon: "close",
              tone: "coral",
              title: "Rezerwacja anulowana",
              text: `Rezerwacja ${cancelId} została anulowana.${b?.paid ? " Zwrot pojawi się w ciągu 5 dni roboczych." : ""}`,
              link: "trips",
            });
            toast("Rezerwacja została anulowana", "info");
          }}
          text={
            <>
              Zgodnie z zasadami anulowania obiektu otrzymasz zwrot na kartę w ciągu 5 dni
              roboczych. Tej operacji nie można cofnąć.
            </>
          }
        />
      )}

      {payId &&
        (() => {
          const b = bookings.find((x) => x.id === payId)!;
          const amount = b.total + (b.penalty ?? 0);
          return (
            <Modal title="Opłać rezerwację" onClose={() => setPayId(null)} size="sm">
              <div className="pay-amount">
                <small>Do zapłaty · #{b.id}</small>
                <strong>{money(amount)}</strong>
              </div>
              <fieldset className="choice-group compact">
                <legend>Metoda płatności</legend>
                {settings.methods.map((m) => (
                  <label key={m.id} className={m.isDefault ? "checked" : ""}>
                    <input type="radio" name="pm" defaultChecked={m.isDefault} />
                    <Icon name="card" size={17} />
                    <span>
                      <strong>
                        {m.brand} •••• {m.last4}
                      </strong>
                    </span>
                  </label>
                ))}
                <label>
                  <input type="radio" name="pm" />
                  <Icon name="smartphone" size={17} />
                  <span>
                    <strong>BLIK</strong>
                  </span>
                </label>
              </fieldset>
              <button
                className="primary-button wide"
                onClick={() => {
                  setBooking(b.id, {
                    paid: true,
                    status: b.status === "pending" ? "confirmed" : b.status,
                  });
                  setPayId(null);
                  toast("Płatność zakończona sukcesem");
                  notify({
                    icon: "check",
                    tone: "green",
                    title: "Płatność przyjęta",
                    text: `Rezerwacja ${b.id} jest opłacona.`,
                    link: "trips",
                  });
                }}
              >
                <Icon name="lock" size={16} />
                Zapłać {money(amount)}
              </button>
            </Modal>
          );
        })()}

      {reviewId && (
        <Modal title="Jak minął pobyt?" onClose={() => setReviewId(null)} size="sm">
          <div className="star-input">
            {[1, 2, 3, 4, 5].map((n) => (
              <button
                key={n}
                className={n <= stars ? "on" : ""}
                onClick={() => setStars(n)}
                aria-label={`${n} gwiazdek`}
              >
                <Icon name="star" size={30} />
              </button>
            ))}
          </div>
          <label className="field">
            <span>Twoja opinia</span>
            <textarea
              rows={4}
              value={reviewText}
              onChange={(e) => setReviewText(e.target.value)}
              placeholder="Co szczególnie Ci się podobało?"
            />
          </label>
          <button
            className="primary-button wide"
            disabled={reviewText.trim().length < 10}
            onClick={() => {
              const b = bookings.find((x) => x.id === reviewId)!;
              update((s) => ({
                ...s,
                bookings: s.bookings.map((x) => (x.id === reviewId ? { ...x, reviewed: true } : x)),
                listings: s.listings.map((l) =>
                  l.id === b.listingId
                    ? {
                        ...l,
                        reviews: l.reviews + 1,
                        rating: (l.rating * l.reviews + stars) / (l.reviews + 1),
                      }
                    : l,
                ),
              }));
              setReviewId(null);
              toast("Dziękujemy! Opinia została opublikowana");
            }}
          >
            Opublikuj opinię
          </button>
          <p className="muted-center">
            Minimum 10 znaków · opinia będzie oznaczona jako zweryfikowana
          </p>
        </Modal>
      )}
    </AccountShell>
  );
}
