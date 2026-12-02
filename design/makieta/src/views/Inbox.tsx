import { useEffect, useRef, useState } from "react";
import { Conversation, formatRange, money } from "../data";
import { Icon } from "../icons";
import { navigate, Route } from "../router";
import { useStore } from "../store";
import {
  AccountShell,
  BookingStatus,
  conversationInMode,
  Empty,
  PaymentStatus,
  useMode,
} from "../components/ui";

const quickReplies: Record<Conversation["role"], string[]> = {
  Gość: [
    "Dziękuję za wiadomość, odpowiem wkrótce.",
    "Zameldowanie jest możliwe od 15:00.",
    "Kod do skrytki wyślę w dniu przyjazdu.",
    "Przypominam o płatności za rezerwację.",
  ],
  Gospodarz: [
    "Dzień dobry, mam pytanie o rezerwację.",
    "O której mogę się zameldować?",
    "Czy jest możliwość późnego wymeldowania?",
  ],
  Wsparcie: ["Dziękuję za pomoc!", "Proszę o kontakt telefoniczny."],
};

export function Inbox({ route, id }: { route: Route; id?: string }) {
  const { conversations, listingById, bookings, update, sendMessage } = useStore();
  const [filter, setFilter] = useState<"all" | Conversation["role"] | "unread">("all");
  const [query, setQuery] = useState("");
  const [text, setText] = useState("");
  const endRef = useRef<HTMLDivElement>(null);

  const mode = useMode(route);
  const list = conversations.filter((c) => {
    if (!conversationInMode(c.role, mode)) return false;
    if (filter === "unread" && !c.unread) return false;
    if (filter !== "all" && filter !== "unread" && c.role !== filter) return false;
    const last = c.messages[c.messages.length - 1]?.text ?? "";
    return `${c.name} ${last}`.toLowerCase().includes(query.toLowerCase());
  });
  const active = conversations.find((c) => c.id === id);
  const listing = active?.listingId ? listingById(active.listingId) : undefined;
  const booking = active?.bookingId ? bookings.find((b) => b.id === active.bookingId) : undefined;

  useEffect(() => {
    if (active?.unread)
      update((s) => ({
        ...s,
        conversations: s.conversations.map((c) => (c.id === active.id ? { ...c, unread: 0 } : c)),
      }));
    endRef.current?.scrollIntoView({ block: "end" });
  }, [active?.id, active?.messages.length, active?.unread, update]);

  function submit(e: React.FormEvent) {
    e.preventDefault();
    if (!active || !text.trim()) return;
    sendMessage(active.id, text.trim());
    setText("");
  }

  return (
    <AccountShell route={route} wide>
      <div className={`inbox ${active ? "has-thread" : ""}`}>
        <section className="conversation-list">
          <div className="inbox-head">
            <h1>Wiadomości</h1>
            <label className="inbox-search">
              <Icon name="search" size={16} />
              <input
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                placeholder="Szukaj rozmów"
              />
            </label>
            <div className="segmented small">
              {(
                [
                  ["all", "Wszystkie"],
                  ["unread", "Nieprzeczytane"],
                  (mode === "host" ? ["Gość", "Goście"] : ["Gospodarz", "Gospodarze"]) as [
                    Conversation["role"],
                    string,
                  ],
                  ["Wsparcie", "Wsparcie"],
                ] as const
              ).map(([k, l]) => (
                <button
                  key={k}
                  className={filter === k ? "current" : ""}
                  onClick={() => setFilter(k)}
                >
                  {l}
                </button>
              ))}
            </div>
          </div>
          <div className="conversations">
            {list.length === 0 && <p className="panel-empty">Brak rozmów</p>}
            {list.map((c) => {
              const last = c.messages[c.messages.length - 1];
              return (
                <button
                  key={c.id}
                  className={`conversation ${c.id === id ? "current" : ""} ${c.unread ? "unread" : ""}`}
                  onClick={() => navigate(`inbox/${c.id}`)}
                >
                  <span className={`avatar ${c.role === "Wsparcie" ? "support" : ""}`}>
                    {c.role === "Wsparcie" ? <Icon name="logo" size={16} /> : c.initials}
                  </span>
                  <span className="conversation-text">
                    <span>
                      <strong>{c.name}</strong>
                      <small>{last?.time ?? "Nowa"}</small>
                    </span>
                    <span className="role">
                      {c.role}
                      {c.listingId && ` · ${listingById(c.listingId)?.title ?? ""}`}
                    </span>
                    <span className="preview">
                      {last
                        ? `${last.from === "me" ? "Ty: " : ""}${last.text}`
                        : "Rozpocznij rozmowę"}
                    </span>
                  </span>
                  {c.unread > 0 && <b>{c.unread}</b>}
                </button>
              );
            })}
          </div>
        </section>

        <section className="thread">
          {!active ? (
            <Empty
              icon="chat"
              title="Wybierz rozmowę"
              text="Wszystkie wiadomości z gośćmi, gospodarzami i wsparciem Nestly w jednym miejscu."
            />
          ) : (
            <>
              <div className="thread-head">
                <button
                  className="icon-only mobile-back"
                  onClick={() => navigate("inbox")}
                  aria-label="Wróć do listy"
                >
                  <Icon name="left" size={18} />
                </button>
                <span className={`avatar ${active.role === "Wsparcie" ? "support" : ""}`}>
                  {active.role === "Wsparcie" ? <Icon name="logo" size={16} /> : active.initials}
                </span>
                <div>
                  <strong>{active.name}</strong>
                  <small>
                    <i className="online" />
                    {active.role} · zwykle odpowiada w ciągu godziny
                  </small>
                </div>
                {listing && (
                  <button
                    className="ghost-button small"
                    onClick={() => navigate(`listing/${listing.id}`)}
                  >
                    <Icon name="eye" size={15} />
                    Oferta
                  </button>
                )}
              </div>
              {listing && (
                <div className="thread-context">
                  <img src={listing.images[0]} alt="" />
                  <div>
                    <strong>{listing.title}</strong>
                    <small>
                      {booking
                        ? `${formatRange(booking.checkIn, booking.checkOut)} · #${booking.id} · ${money(booking.total)}`
                        : listing.location}
                    </small>
                  </div>
                  {booking && (
                    <div className="context-pills">
                      <BookingStatus status={booking.status} />
                      <PaymentStatus booking={booking} />
                    </div>
                  )}
                  {booking && !booking.paid && booking.status !== "cancelled" && (
                    <button
                      className="small-button"
                      onClick={() => navigate(booking.side === "host" ? "unpaid" : "trips")}
                    >
                      {booking.side === "host" ? "Akcje płatności" : "Zapłać"}
                    </button>
                  )}
                </div>
              )}
              <div className="messages">
                {active.messages.length === 0 && (
                  <p className="panel-empty">Napisz pierwszą wiadomość do {active.name}.</p>
                )}
                {active.messages.map((m) => (
                  <div key={m.id} className={`bubble ${m.from}`}>
                    <p>{m.text}</p>
                    <small>
                      {m.time}
                      {m.from === "me" && (
                        <>
                          {" "}
                          · <Icon name="check" size={11} />
                        </>
                      )}
                    </small>
                  </div>
                ))}
                <div ref={endRef} />
              </div>
              <div className="quick-replies">
                {quickReplies[active.role].map((q) => (
                  <button key={q} onClick={() => setText(q)}>
                    {q}
                  </button>
                ))}
              </div>
              <form className="composer" onSubmit={submit}>
                <textarea
                  rows={1}
                  value={text}
                  onChange={(e) => setText(e.target.value)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" && !e.shiftKey) submit(e);
                  }}
                  placeholder={`Napisz do ${active.name.split(" ")[0]}…`}
                />
                <button className="primary-button" disabled={!text.trim()} aria-label="Wyślij">
                  <Icon name="send" size={16} />
                </button>
              </form>
            </>
          )}
        </section>
      </div>
    </AccountShell>
  );
}
