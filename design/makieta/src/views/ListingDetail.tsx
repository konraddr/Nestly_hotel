import { useState } from "react";
import {
  amenityIcons,
  bookingTotal,
  cityTax,
  formatRange,
  guestsLabel,
  isoDay,
  money,
  nightsBetween,
  nightsLabel,
  serviceFee,
} from "../data";
import { Icon } from "../icons";
import { navigate } from "../router";
import { uid, useStore } from "../store";

const reviews = [
  {
    name: "Magdalena",
    initials: "MK",
    date: "czerwiec",
    text: "Wszystko zgodne z opisem, bardzo czysto i cicho. Kontakt z gospodarzem błyskawiczny.",
  },
  {
    name: "Jakub",
    initials: "JR",
    date: "maj",
    text: "Świetna lokalizacja, wygodne łóżko i szybkie Wi-Fi. Na pewno wrócimy!",
  },
  {
    name: "Hanna",
    initials: "HB",
    date: "kwiecień",
    text: "Piękne wnętrze i dbałość o detale. Zameldowanie bezkontaktowe działało bez zarzutu.",
  },
];

export function ListingDetail({ id }: { id: number }) {
  const { listingById, search, saved, settings, update, toast, notify, openConversation, platform } =
    useStore();
  const listing = listingById(id);
  const [checkIn, setCheckIn] = useState(search.checkIn);
  const [checkOut, setCheckOut] = useState(search.checkOut);
  const [guests, setGuests] = useState(search.guests);
  const [step, setStep] = useState<0 | 1 | 2>(0);
  const [payNow, setPayNow] = useState(true);
  const [method, setMethod] = useState(settings.methods.find((m) => m.isDefault)?.id ?? "blik");
  const [note, setNote] = useState("");
  const [lightbox, setLightbox] = useState<number | null>(null);

  if (!listing) {
    return (
      <main className="page narrow">
        <div className="empty">
          <Icon name="search" size={22} />
          <strong>Nie znaleziono obiektu</strong>
          <button onClick={() => navigate("")}>Wróć do wyszukiwania</button>
        </div>
      </main>
    );
  }

  const nights = nightsBetween(checkIn, checkOut);
  const subtotal = listing.price * nights;
  const fee = Math.round((subtotal * platform.guestFee) / 100);
  const total = bookingTotal(listing.price, nights, guests) - serviceFee(subtotal) + fee;
  const isSaved = saved.includes(listing.id);
  const invalid = checkOut <= checkIn || guests > listing.maxGuests;

  function confirm() {
    if (!listing) return;
    const bookingId = `NS-${Math.floor(48500 + Math.random() * 900)}`;
    update((s) => ({
      ...s,
      bookings: [
        {
          id: bookingId,
          listingId: listing.id,
          side: "guest",
          guestName: s.settings.name,
          guestInitials: "KN",
          checkIn,
          checkOut,
          guests,
          total,
          status: listing.instant ? "confirmed" : "pending",
          paid: payNow,
          dueDate: payNow ? undefined : isoDay(3),
          createdAt: isoDay(0),
        },
        ...s.bookings,
      ],
    }));
    if (note.trim()) {
      const conversationId = openConversation(listing, bookingId);
      setTimeout(
        () =>
          update((s) => ({
            ...s,
            conversations: s.conversations.map((c) =>
              c.id === conversationId
                ? {
                    ...c,
                    messages: [
                      ...c.messages,
                      { id: uid("m"), from: "me", text: note.trim(), time: "Przed chwilą" },
                    ],
                  }
                : c,
            ),
          })),
        0,
      );
    }
    notify({
      icon: "calendar",
      tone: "green",
      title: listing.instant ? "Rezerwacja potwierdzona" : "Wysłano prośbę o rezerwację",
      text: `${listing.title}, ${formatRange(checkIn, checkOut)}`,
      link: "trips",
    });
    setStep(2);
  }

  function message() {
    if (!listing) return;
    const conversationId = openConversation(listing);
    navigate(`inbox/${conversationId}`);
  }

  return (
    <main className="page detail-page">
      <button
        className="back-link"
        onClick={() => (history.length > 1 ? history.back() : navigate(""))}
      >
        <Icon name="left" size={16} />
        Wróć do wyników
      </button>
      <div className="detail-head">
        <div>
          <h1>{listing.title}</h1>
          <p>
            <span className="rating">
              <Icon name="star" size={14} /> {listing.rating.toFixed(2).replace(".", ",")}{" "}
              <em>({listing.reviews} opinii)</em>
            </span>
            <span className="sep" />
            <Icon name="pin" size={14} />
            {listing.location}
            <span className="sep" />
            <span
              className={`badge inline ${listing.badge === "Zweryfikowany Hotel" ? "verified" : ""}`}
            >
              <Icon name={listing.badge === "Zweryfikowany Hotel" ? "shield" : "crown"} size={13} />
              {listing.badge}
            </span>
          </p>
        </div>
        <div className="detail-actions">
          <button
            className="ghost-button"
            onClick={() => {
              navigator.clipboard?.writeText(window.location.href);
              toast("Link skopiowany do schowka");
            }}
          >
            <Icon name="upload" size={16} />
            Udostępnij
          </button>
          <button
            className={`ghost-button ${isSaved ? "saved" : ""}`}
            onClick={() =>
              update((s) => ({
                ...s,
                saved: isSaved ? s.saved.filter((x) => x !== listing.id) : [...s.saved, listing.id],
              }))
            }
          >
            <Icon name="heart" size={16} />
            {isSaved ? "Zapisano" : "Zapisz"}
          </button>
        </div>
      </div>

      <div className="gallery">
        {listing.images.slice(0, 3).map((src, index) => (
          <button
            key={src + index}
            className={`gallery-item g${index}`}
            onClick={() => setLightbox(index)}
          >
            <img src={src} alt={`${listing.title}, zdjęcie ${index + 1}`} />
          </button>
        ))}
        <button className="gallery-all" onClick={() => setLightbox(0)}>
          <Icon name="grid" size={15} />
          Pokaż wszystkie zdjęcia
        </button>
      </div>

      <div className="detail-layout">
        <div className="detail-main">
          <section className="host-row">
            <div>
              <h2>{listing.type}</h2>
              <p>
                {guestsLabel(listing.maxGuests)} · {listing.bedrooms}{" "}
                {listing.bedrooms === 1 ? "sypialnia" : "sypialnie"} · {listing.bathrooms}{" "}
                {listing.bathrooms === 1 ? "łazienka" : "łazienki"}
              </p>
            </div>
            <div className="host-chip">
              <span className="avatar">{listing.hostInitials}</span>
              <div>
                <small>Gospodarz</small>
                <strong>{listing.host}</strong>
              </div>
            </div>
          </section>
          <section className="highlights">
            {listing.instant && (
              <div>
                <Icon name="zap" size={20} />
                <span>
                  <strong>Natychmiastowa rezerwacja</strong>
                  <small>Potwierdzenie od razu, bez czekania na gospodarza.</small>
                </span>
              </div>
            )}
            <div>
              <Icon name="shield" size={20} />
              <span>
                <strong>Zasady anulowania: {listing.cancellation}</strong>
                <small>
                  {listing.cancellation === "Elastyczne"
                    ? "Pełny zwrot do 24 h przed przyjazdem."
                    : listing.cancellation === "Umiarkowane"
                      ? "Pełny zwrot do 5 dni przed przyjazdem."
                      : "Zwrot 50% do 7 dni przed przyjazdem."}
                </small>
              </span>
            </div>
            <div>
              <Icon name="door" size={20} />
              <span>
                <strong>Samodzielne zameldowanie</strong>
                <small>Skrytka na klucze lub recepcja 24/7.</small>
              </span>
            </div>
          </section>
          <section className="detail-section">
            <h3>O obiekcie</h3>
            <p>{listing.description}</p>
          </section>
          <section className="detail-section">
            <h3>Udogodnienia</h3>
            <ul className="amenity-grid">
              {listing.amenities.map((a) => (
                <li key={a}>
                  <Icon name={amenityIcons[a]} size={20} />
                  {a}
                </li>
              ))}
            </ul>
          </section>
          <section className="detail-section">
            <h3>
              <Icon name="star" size={18} /> {listing.rating.toFixed(2).replace(".", ",")} ·{" "}
              {listing.reviews} zweryfikowanych opinii
            </h3>
            <div className="score-bars">
              {[
                ["Czystość", 4.9],
                ["Komunikacja", 5],
                ["Lokalizacja", 4.8],
                ["Stosunek jakości do ceny", 4.7],
              ].map(([label, value]) => (
                <div key={label as string}>
                  <span>{label}</span>
                  <i>
                    <b style={{ width: `${((value as number) / 5) * 100}%` }} />
                  </i>
                  <strong>{(value as number).toFixed(1).replace(".", ",")}</strong>
                </div>
              ))}
            </div>
            <div className="review-list">
              {reviews.map((r) => (
                <article key={r.name}>
                  <div>
                    <span className="avatar">{r.initials}</span>
                    <span>
                      <strong>{r.name}</strong>
                      <small>{r.date} · pobyt zweryfikowany</small>
                    </span>
                  </div>
                  <p>{r.text}</p>
                </article>
              ))}
            </div>
          </section>
          <section className="detail-section contact-host">
            <div>
              <h3>Masz pytania do gospodarza?</h3>
              <p>Odpowiada zwykle w ciągu godziny. Rozmowa trafi do Twojej skrzynki odbiorczej.</p>
            </div>
            <button className="ghost-button" onClick={message}>
              <Icon name="chat" size={16} />
              Napisz wiadomość
            </button>
          </section>
        </div>

        <aside className="booking-card">
          <div className="booking-price">
            <p>
              {listing.oldPrice && <s>{listing.oldPrice} zł</s>}
              <strong>{listing.price} zł</strong>
              <span>/ noc</span>
            </p>
            <span className="rating">
              <Icon name="star" size={13} /> {listing.rating.toFixed(2).replace(".", ",")}
            </span>
          </div>
          <div className="booking-fields">
            <label>
              <span>Zameldowanie</span>
              <input
                type="date"
                value={checkIn}
                min={isoDay(0)}
                onChange={(e) => {
                  setCheckIn(e.target.value);
                  if (e.target.value >= checkOut) setCheckOut(e.target.value);
                }}
              />
            </label>
            <label>
              <span>Wymeldowanie</span>
              <input
                type="date"
                value={checkOut}
                min={checkIn}
                onChange={(e) => setCheckOut(e.target.value)}
              />
            </label>
            <div className="booking-guests">
              <span>
                Goście<strong>{guestsLabel(guests)}</strong>
              </span>
              <div>
                <button onClick={() => setGuests(Math.max(1, guests - 1))} aria-label="Mniej gości">
                  <Icon name="minus" size={14} />
                </button>
                <button
                  onClick={() => setGuests(Math.min(listing.maxGuests, guests + 1))}
                  aria-label="Więcej gości"
                >
                  <Icon name="plus" size={14} />
                </button>
              </div>
            </div>
          </div>
          {listing.scarcity && (
            <p className="scarcity">Ostatnia szansa! Został 1 pokój w tym terminie</p>
          )}
          <button
            className="primary-button wide"
            disabled={invalid || listing.ownedByMe}
            onClick={() => setStep(1)}
          >
            {listing.ownedByMe
              ? "To Twój obiekt"
              : listing.instant
                ? "Zarezerwuj"
                : "Poproś o rezerwację"}
          </button>
          <p className="muted-center">Nie pobieramy jeszcze opłaty</p>
          <dl className="price-breakdown">
            <div>
              <dt>
                {listing.price} zł × {nightsLabel(nights)}
              </dt>
              <dd>{money(subtotal)}</dd>
            </div>
            <div>
              <dt>Opłata za sprzątanie</dt>
              <dd>60 zł</dd>
            </div>
            <div>
              <dt>Opłata serwisowa Nestly</dt>
              <dd>{money(fee)}</dd>
            </div>
            <div>
              <dt>Opłata miejscowa</dt>
              <dd>{money(cityTax(nights, guests))}</dd>
            </div>
            <div className="total">
              <dt>Razem</dt>
              <dd>{money(total)}</dd>
            </div>
          </dl>
        </aside>
      </div>

      {step > 0 && (
        <div
          className="modal-backdrop"
          onMouseDown={(e) => e.target === e.currentTarget && step === 1 && setStep(0)}
        >
          <div className="modal" role="dialog" aria-modal="true" aria-label="Potwierdź rezerwację">
            {step === 1 ? (
              <>
                <div className="modal-head">
                  <h2>Potwierdź i zapłać</h2>
                  <button className="icon-only" onClick={() => setStep(0)} aria-label="Zamknij">
                    <Icon name="close" size={18} />
                  </button>
                </div>
                <div className="modal-summary">
                  <img src={listing.images[0]} alt="" />
                  <div>
                    <strong>{listing.title}</strong>
                    <small>
                      {formatRange(checkIn, checkOut)} · {guestsLabel(guests)}
                    </small>
                    <b>{money(total)}</b>
                  </div>
                </div>
                <fieldset className="choice-group">
                  <legend>Kiedy chcesz zapłacić?</legend>
                  <label className={payNow ? "checked" : ""}>
                    <input type="radio" checked={payNow} onChange={() => setPayNow(true)} />
                    <span>
                      <strong>Zapłać teraz {money(total)}</strong>
                      <small>Rezerwacja zostanie opłacona od razu.</small>
                    </span>
                  </label>
                  <label className={!payNow ? "checked" : ""}>
                    <input type="radio" checked={!payNow} onChange={() => setPayNow(false)} />
                    <span>
                      <strong>Zapłać później</strong>
                      <small>
                        Masz 3 dni na płatność. Po tym terminie gospodarz może naliczyć opłatę.
                      </small>
                    </span>
                  </label>
                </fieldset>
                {payNow && (
                  <fieldset className="choice-group compact">
                    <legend>Metoda płatności</legend>
                    {settings.methods.map((m) => (
                      <label key={m.id} className={method === m.id ? "checked" : ""}>
                        <input
                          type="radio"
                          checked={method === m.id}
                          onChange={() => setMethod(m.id)}
                        />
                        <Icon name="card" size={17} />
                        <span>
                          <strong>
                            {m.brand} •••• {m.last4}
                          </strong>
                        </span>
                      </label>
                    ))}
                    <label className={method === "blik" ? "checked" : ""}>
                      <input
                        type="radio"
                        checked={method === "blik"}
                        onChange={() => setMethod("blik")}
                      />
                      <Icon name="smartphone" size={17} />
                      <span>
                        <strong>BLIK</strong>
                      </span>
                    </label>
                  </fieldset>
                )}
                <label className="field">
                  <span>Wiadomość do gospodarza (opcjonalnie)</span>
                  <textarea
                    rows={2}
                    value={note}
                    onChange={(e) => setNote(e.target.value)}
                    placeholder="Np. planowana godzina przyjazdu"
                  />
                </label>
                <button className="primary-button wide" onClick={confirm}>
                  <Icon name="lock" size={16} />
                  {payNow ? `Zapłać ${money(total)}` : "Potwierdź rezerwację"}
                </button>
                <p className="muted-center">
                  <Icon name="shield" size={13} /> Płatność chroniona szyfrowaniem i 3D Secure
                </p>
              </>
            ) : (
              <div className="success-state">
                <span>
                  <Icon name="check" size={28} />
                </span>
                <h2>{listing.instant ? "Rezerwacja potwierdzona!" : "Prośba wysłana!"}</h2>
                <p>
                  {listing.instant
                    ? "Szczegóły znajdziesz w zakładce Moje rezerwacje."
                    : "Gospodarz odpowie zwykle w ciągu kilku godzin."}
                  {!payNow && " Pamiętaj o płatności w ciągu 3 dni."}
                </p>
                <div>
                  <button className="ghost-button" onClick={() => setStep(0)}>
                    Zostań tutaj
                  </button>
                  <button className="primary-button" onClick={() => navigate("trips")}>
                    Moje rezerwacje
                    <Icon name="arrowRight" size={16} />
                  </button>
                </div>
              </div>
            )}
          </div>
        </div>
      )}

      {lightbox !== null && (
        <div className="lightbox" onClick={() => setLightbox(null)}>
          <button className="icon-only light" aria-label="Zamknij">
            <Icon name="close" size={20} />
          </button>
          <button
            className="lightbox-nav prev"
            onClick={(e) => {
              e.stopPropagation();
              setLightbox((lightbox - 1 + listing.images.length) % listing.images.length);
            }}
            aria-label="Poprzednie"
          >
            <Icon name="left" size={20} />
          </button>
          <img src={listing.images[lightbox]} alt="" onClick={(e) => e.stopPropagation()} />
          <button
            className="lightbox-nav next"
            onClick={(e) => {
              e.stopPropagation();
              setLightbox((lightbox + 1) % listing.images.length);
            }}
            aria-label="Następne"
          >
            <Icon name="right" size={20} />
          </button>
          <span className="lightbox-count">
            {lightbox + 1} / {listing.images.length}
          </span>
        </div>
      )}
    </main>
  );
}
