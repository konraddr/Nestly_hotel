import { useState } from "react";
import { isoDay, money, nightsBetween, Ticket, TicketStatus } from "../data";
import { Icon } from "../icons";
import { Route } from "../router";
import { nowTime, uid, useStore } from "../store";
import { AccountShell, Empty, Modal, PageTitle, Stat } from "../components/ui";
import { downloadFile } from "./Trips";

const categories: Ticket["category"][] = [
  "Płatność",
  "Rezerwacja",
  "Obiekt",
  "Bezpieczeństwo",
  "Konto",
  "Inne",
];
const statusTone: Record<TicketStatus, string> = {
  Otwarte: "blue",
  "W toku": "amber",
  Rozwiązane: "green",
};
const periods = { "30 dni": 1, "90 dni": 2.7, "12 miesięcy": 10.4 } as const;

export function Reports({ route }: { route: Route }) {
  const { tickets, bookings, listings, update, toast, can, platform, scopedListingIds, log } = useStore();
  const canReports = can("reports.view");
  const canExport = can("reports.export");
  const canTickets = can("tickets.manage");
  const rate = platform.commission / 100;
  const [tab, setTab] = useState<"tickets" | "reports">("tickets");
  const [statusFilter, setStatusFilter] = useState<"all" | TicketStatus>("all");
  const [selected, setSelected] = useState<string | null>(tickets[0]?.id ?? null);
  const [reply, setReply] = useState("");
  const [creating, setCreating] = useState(false);
  const [form, setForm] = useState({
    category: "Rezerwacja" as Ticket["category"],
    priority: "Średni" as Ticket["priority"],
    bookingId: "",
    subject: "",
    description: "",
  });
  const [period, setPeriod] = useState<keyof typeof periods>("30 dni");

  const shownTickets = tickets.filter((t) => statusFilter === "all" || t.status === statusFilter);
  const ticket = tickets.find((t) => t.id === selected);
  const setTicket = (id: string, patch: Partial<Ticket>) =>
    update((s) => ({
      ...s,
      tickets: s.tickets.map((t) => (t.id === id ? { ...t, ...patch } : t)),
    }));

  function addReply(e: React.FormEvent) {
    e.preventDefault();
    if (!ticket || !reply.trim()) return;
    setTicket(ticket.id, {
      status: ticket.status === "Rozwiązane" ? "Otwarte" : ticket.status,
      messages: [
        ...ticket.messages,
        { id: uid("t"), from: "me", text: reply.trim(), time: nowTime() },
      ],
    });
    setReply("");
  }

  function createTicket() {
    if (form.subject.trim().length < 5 || form.description.trim().length < 15)
      return toast("Uzupełnij temat (min. 5 znaków) i opis (min. 15 znaków)", "error");
    const id = `ZG-${1043 + tickets.length}`;
    const t: Ticket = {
      id,
      subject: form.subject.trim(),
      category: form.category,
      priority: form.priority,
      status: "Otwarte",
      bookingId: form.bookingId || undefined,
      createdAt: isoDay(0),
      messages: [{ id: uid("t"), from: "me", text: form.description.trim(), time: nowTime() }],
    };
    update((s) => ({ ...s, tickets: [t, ...s.tickets] }));
    setSelected(id);
    setCreating(false);
    setStatusFilter("all");
    setForm({
      category: "Rezerwacja",
      priority: "Średni",
      bookingId: "",
      subject: "",
      description: "",
    });
    toast(`Zgłoszenie ${id} zostało utworzone`);
    setTimeout(
      () =>
        update((s) => ({
          ...s,
          tickets: s.tickets.map((x) =>
            x.id === id
              ? {
                  ...x,
                  status: "W toku",
                  messages: [
                    ...x.messages,
                    {
                      id: uid("t"),
                      from: "support",
                      text: "Dzień dobry, dziękujemy za zgłoszenie. Konsultant Nestly zajmuje się sprawą i odpowie najpóźniej w ciągu 2 godzin.",
                      time: nowTime(),
                    },
                  ],
                }
              : x,
          ),
        })),
      2500,
    );
  }

  // Report data
  const factor = periods[period];
  const mine = listings.filter((l) => l.ownedByMe && scopedListingIds.has(l.id));
  const rows = mine.map((l) => {
    const bs = bookings.filter(
      (b) => b.side === "host" && b.listingId === l.id && b.status !== "cancelled",
    );
    const nights = Math.round(
      bs.reduce((s, b) => s + nightsBetween(b.checkIn, b.checkOut), 0) * factor,
    );
    const gross = Math.round(
      bs.reduce((s, b) => s + b.total, 0) * factor +
        (l.status === "active" ? l.price * 6 * factor : 0),
    );
    return {
      listing: l,
      count: Math.round(bs.length * factor),
      nights,
      gross,
      occupancy: l.occupancy,
    };
  });
  const gross = rows.reduce((s, r) => s + r.gross, 0);
  const fee = gross * rate;
  const totalNights = rows.reduce((s, r) => s + r.nights, 0);
  const totalCount = rows.reduce((s, r) => s + r.count, 0);
  const maxGross = Math.max(1, ...rows.map((r) => r.gross));

  function exportCsv() {
    const lines = [
      [
        "Obiekt",
        "Lokalizacja",
        "Rezerwacje",
        "Noce",
        "Przychód brutto (PLN)",
        "Prowizja (PLN)",
        "Netto (PLN)",
        "Obłożenie (%)",
      ].join(";"),
      ...rows.map((r) =>
        [
          r.listing.title,
          r.listing.location,
          r.count,
          r.nights,
          r.gross,
          Math.round(r.gross * rate),
          Math.round(r.gross * (1 - rate)),
          r.occupancy,
        ].join(";"),
      ),
    ];
    downloadFile(
      `raport-nestly-${period.replace(" ", "-")}.csv`,
      "\uFEFF" + lines.join("\n"),
      "text/csv",
    );
    toast("Raport CSV został pobrany");
  }

  return (
    <AccountShell route={route}>
      <PageTitle
        eyebrow="Konto"
        title="System zgłoszeń / Raporty"
        text="Zgłaszaj problemy, śledź ich status i analizuj wyniki swoich obiektów."
        actions={
          tab === "tickets" ? (
            <button className="primary-button" onClick={() => setCreating(true)}>
              <Icon name="plus" size={16} />
              Nowe zgłoszenie
            </button>
          ) : (
            <>
              <button className="ghost-button" disabled={!canExport} title={canExport ? undefined : "Brak uprawnień: Eksport danych"} onClick={() => window.print()}>
                <Icon name="receipt" size={16} />
                Drukuj
              </button>
              <button className="primary-button" disabled={!canExport} title={canExport ? undefined : "Brak uprawnień: Eksport danych"} onClick={exportCsv}>
                <Icon name="download" size={16} />
                Eksportuj CSV
              </button>
            </>
          )
        }
      />

      <div className="tabs">
        <button className={tab === "tickets" ? "current" : ""} onClick={() => setTab("tickets")}>
          Zgłoszenia<b>{tickets.filter((t) => t.status !== "Rozwiązane").length}</b>
        </button>
        {canReports && (
          <button className={tab === "reports" ? "current" : ""} onClick={() => setTab("reports")}>
            Raporty finansowe
          </button>
        )}
      </div>

      {tab === "tickets" || !canReports ? (
        <div className="tickets">
          <section className="ticket-list">
            <div className="segmented small">
              {(["all", "Otwarte", "W toku", "Rozwiązane"] as const).map((s) => (
                <button
                  key={s}
                  className={statusFilter === s ? "current" : ""}
                  onClick={() => setStatusFilter(s)}
                >
                  {s === "all" ? "Wszystkie" : s}
                </button>
              ))}
            </div>
            {shownTickets.length === 0 && <p className="panel-empty">Brak zgłoszeń</p>}
            {shownTickets.map((t) => (
              <button
                key={t.id}
                className={`ticket-item ${t.id === selected ? "current" : ""}`}
                onClick={() => setSelected(t.id)}
              >
                <span>
                  <small>
                    #{t.id} · {t.category}
                  </small>
                  <span className={`pill ${statusTone[t.status]}`}>
                    <i />
                    {t.status}
                  </span>
                </span>
                <strong>{t.subject}</strong>
                <span className="ticket-meta">
                  <span className={`priority ${t.priority}`}>Priorytet: {t.priority}</span>
                  <small>{t.messages.length} wiad.</small>
                </span>
              </button>
            ))}
          </section>
          <section className="ticket-detail panel">
            {!ticket ? (
              <Empty icon="flag" title="Wybierz zgłoszenie" />
            ) : (
              <>
                <div className="ticket-head">
                  <div>
                    <small className="muted">
                      #{ticket.id} · {ticket.category}
                      {ticket.bookingId && ` · rezerwacja ${ticket.bookingId}`}
                    </small>
                    <h2>{ticket.subject}</h2>
                  </div>
                  <div className="ticket-controls">
                    <span className={`pill ${statusTone[ticket.status]}`}>
                      <i />
                      {ticket.status}
                    </span>
                    {!canTickets ? null : ticket.status !== "Rozwiązane" ? (
                      <button
                        className="ghost-button small"
                        onClick={() => {
                          setTicket(ticket.id, { status: "Rozwiązane" });
                          log("zamknął(a) zgłoszenie", `${ticket.id} · ${ticket.subject}`, "green");
                          toast("Zgłoszenie oznaczone jako rozwiązane");
                        }}
                      >
                        <Icon name="check" size={14} />
                        Rozwiązane
                      </button>
                    ) : (
                      <button
                        className="ghost-button small"
                        onClick={() => setTicket(ticket.id, { status: "Otwarte" })}
                      >
                        Otwórz ponownie
                      </button>
                    )}
                  </div>
                </div>
                <div className="timeline">
                  {ticket.messages.map((m) => (
                    <div key={m.id} className={`timeline-item ${m.from}`}>
                      <span className={`avatar sm ${m.from === "support" ? "support" : ""}`}>
                        {m.from === "support" ? <Icon name="logo" size={13} /> : "Ty"}
                      </span>
                      <div>
                        <strong>
                          {m.from === "support" ? "Wsparcie Nestly" : "Ty"}
                          <small>{m.time}</small>
                        </strong>
                        <p>{m.text}</p>
                      </div>
                    </div>
                  ))}
                </div>
                <form className="composer" onSubmit={addReply}>
                  <textarea
                    rows={2}
                    value={reply}
                    onChange={(e) => setReply(e.target.value)}
                    placeholder="Dodaj odpowiedź lub dodatkowe informacje…"
                  />
                  <button className="primary-button" disabled={!reply.trim()} aria-label="Wyślij">
                    <Icon name="send" size={16} />
                  </button>
                </form>
              </>
            )}
          </section>
        </div>
      ) : (
        <>
          <div className="report-toolbar">
            <div className="segmented">
              {(Object.keys(periods) as (keyof typeof periods)[]).map((p) => (
                <button
                  key={p}
                  className={period === p ? "current" : ""}
                  onClick={() => setPeriod(p)}
                >
                  {p}
                </button>
              ))}
            </div>
            <span className="muted small">
              Dane dla {mine.length} obiektów · zaktualizowano dziś
            </span>
          </div>
          <div className="stats-grid">
            <Stat icon="wallet" tone="green" label="Przychód brutto" value={money(gross)} />
            <Stat icon="receipt" tone="coral" label={`Prowizja Nestly (${platform.commission}%)`} value={money(fee)} />
            <Stat icon="card" tone="blue" label="Wypłaty netto" value={money(gross - fee)} />
            <Stat
              icon="calendar"
              tone="amber"
              label="Rezerwacje / noce"
              value={`${totalCount} / ${totalNights}`}
              hint={`ADR: ${money(gross / Math.max(1, totalNights))}`}
            />
          </div>
          <section className="panel">
            <div className="panel-head">
              <h2>Wyniki według obiektu</h2>
            </div>
            <div className="table report-table">
              <div className="table-row head">
                <span>Obiekt</span>
                <span>Rezerwacje</span>
                <span>Noce</span>
                <span>Obłożenie</span>
                <span>Przychód</span>
              </div>
              {rows.map((r) => (
                <div className="table-row" key={r.listing.id}>
                  <span className="person">
                    <img src={r.listing.images[0]} alt="" />
                    <span>
                      <strong>{r.listing.title}</strong>
                      <small>{r.listing.location}</small>
                    </span>
                  </span>
                  <span>{r.count}</span>
                  <span>{r.nights}</span>
                  <span>
                    <span className="meter">
                      <i style={{ width: `${r.occupancy}%` }} />
                    </span>
                    {r.occupancy}%
                  </span>
                  <span className="revenue-cell">
                    <strong>{money(r.gross)}</strong>
                    <span className="meter coral">
                      <i style={{ width: `${(r.gross / maxGross) * 100}%` }} />
                    </span>
                  </span>
                </div>
              ))}
              <div className="table-row total">
                <span>Razem</span>
                <span>{totalCount}</span>
                <span>{totalNights}</span>
                <span />
                <span>
                  <strong>{money(gross)}</strong>
                </span>
              </div>
            </div>
          </section>
        </>
      )}

      {creating && (
        <Modal title="Nowe zgłoszenie" onClose={() => setCreating(false)}>
          <div className="form-grid">
            <label className="field">
              <span>Kategoria</span>
              <select
                value={form.category}
                onChange={(e) =>
                  setForm({ ...form, category: e.target.value as Ticket["category"] })
                }
              >
                {categories.map((c) => (
                  <option key={c}>{c}</option>
                ))}
              </select>
            </label>
            <label className="field">
              <span>Priorytet</span>
              <select
                value={form.priority}
                onChange={(e) =>
                  setForm({ ...form, priority: e.target.value as Ticket["priority"] })
                }
              >
                {(["Niski", "Średni", "Wysoki"] as const).map((p) => (
                  <option key={p}>{p}</option>
                ))}
              </select>
            </label>
            <label className="field span-2">
              <span>Powiązana rezerwacja (opcjonalnie)</span>
              <select
                value={form.bookingId}
                onChange={(e) => setForm({ ...form, bookingId: e.target.value })}
              >
                <option value="">Brak</option>
                {bookings.map((b) => (
                  <option key={b.id} value={b.id}>
                    {b.id} · {listings.find((l) => l.id === b.listingId)?.title ?? "Obiekt"} ·{" "}
                    {b.side === "host" ? b.guestName : "mój pobyt"}
                  </option>
                ))}
              </select>
            </label>
            <label className="field span-2">
              <span>Temat</span>
              <input
                value={form.subject}
                onChange={(e) => setForm({ ...form, subject: e.target.value })}
                placeholder="Krótko opisz problem"
              />
            </label>
            <label className="field span-2">
              <span>Opis</span>
              <textarea
                rows={4}
                value={form.description}
                onChange={(e) => setForm({ ...form, description: e.target.value })}
                placeholder="Co się stało? Podaj jak najwięcej szczegółów."
              />
            </label>
          </div>
          <div className="modal-actions">
            <button className="ghost-button" onClick={() => setCreating(false)}>
              Anuluj
            </button>
            <button className="primary-button" onClick={createTicket}>
              Wyślij zgłoszenie
            </button>
          </div>
        </Modal>
      )}
    </AccountShell>
  );
}
