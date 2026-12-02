import { useState } from "react";
import { Booking, formatDate, formatRange, guestsLabel, isoDay, money } from "../data";
import { Icon } from "../icons";
import { navigate, Route } from "../router";
import { nowTime, uid, useStore } from "../store";
import { AccountShell, Confirm, Empty, Modal, PageTitle, Stat } from "../components/ui";

function dueInfo(b: Booking) {
  if (!b.dueDate) return { overdue: false, label: "Brak terminu", days: 0 };
  const days = Math.round(
    (new Date(b.dueDate).getTime() - new Date(isoDay(0)).getTime()) / 86400000,
  );
  if (days < 0)
    return { overdue: true, days, label: `Po terminie ${-days} ${-days === 1 ? "dzień" : "dni"}` };
  if (days === 0) return { overdue: false, days, label: "Termin mija dziś" };
  return { overdue: false, days, label: `Zostało ${days} ${days === 1 ? "dzień" : "dni"}` };
}

export function Unpaid({ route }: { route: Route }) {
  const { bookings, listingById, update, toast, notify, openConversation, scopedListingIds } = useStore();
  const [penaltyFor, setPenaltyFor] = useState<string | null>(null);
  const [penaltyPct, setPenaltyPct] = useState(10);
  const [cancelFor, setCancelFor] = useState<string | null>(null);
  const [filter, setFilter] = useState<"all" | "overdue" | "upcoming">("all");

  const unpaid = bookings
    .filter(
      (b) =>
        b.side === "host" &&
        !b.paid &&
        b.status !== "cancelled" &&
        scopedListingIds.has(b.listingId),
    )
    .sort((a, b) => (a.dueDate ?? "").localeCompare(b.dueDate ?? ""));
  const shown = unpaid.filter(
    (b) => filter === "all" || (filter === "overdue" ? dueInfo(b).overdue : !dueInfo(b).overdue),
  );
  const overdue = unpaid.filter((b) => dueInfo(b).overdue);
  const totalDue = unpaid.reduce((s, b) => s + b.total + (b.penalty ?? 0), 0);
  const penalties = unpaid.reduce((s, b) => s + (b.penalty ?? 0), 0);
  const guestUnpaid = bookings.filter(
    (b) => b.side === "guest" && !b.paid && b.status !== "cancelled",
  );

  const setBooking = (id: string, patch: Partial<Booking>) =>
    update((s) => ({
      ...s,
      bookings: s.bookings.map((b) => (b.id === id ? { ...b, ...patch } : b)),
    }));

  function remind(b: Booking, silent = false) {
    const l = listingById(b.listingId)!;
    const conversationId = openConversation(l, b.id, {
      name: b.guestName,
      initials: b.guestInitials,
      role: "Gość",
    });
    const text = `Dzień dobry! Przypominam o płatności ${money(b.total + (b.penalty ?? 0))} za rezerwację ${b.id} (${formatRange(b.checkIn, b.checkOut)}). Termin: ${b.dueDate ? formatDate(b.dueDate, { day: "numeric", month: "long" }) : "—"}. Dziękuję!`;
    update((s) => ({
      ...s,
      bookings: s.bookings.map((x) =>
        x.id === b.id ? { ...x, reminders: (x.reminders ?? 0) + 1 } : x,
      ),
      conversations: s.conversations.map((c) =>
        c.id === conversationId
          ? { ...c, messages: [...c.messages, { id: uid("m"), from: "me", text, time: nowTime() }] }
          : c,
      ),
    }));
    if (!silent) toast(`Wysłano przypomnienie do ${b.guestName} (e-mail, push i czat)`);
  }

  const target = unpaid.find((b) => b.id === penaltyFor);

  return (
    <AccountShell route={route}>
      <PageTitle
        eyebrow="Panel gospodarza"
        title="Niezapłacone rezerwacje"
        text="Monitoruj zaległe płatności i podejmuj działania jednym kliknięciem."
        actions={
          unpaid.length > 0 && (
            <button
              className="ghost-button"
              onClick={() => {
                unpaid.forEach((b) => remind(b, true));
                toast(`Wysłano ${unpaid.length} przypomnień`);
              }}
            >
              <Icon name="bell" size={16} />
              Przypomnij wszystkim
            </button>
          )
        }
      />

      <div className="stats-grid three">
        <Stat
          icon="wallet"
          tone="coral"
          label="Łącznie do zapłaty"
          value={money(totalDue)}
          hint={`${unpaid.length} rezerwacji`}
        />
        <Stat
          icon="alert"
          tone="amber"
          label="Po terminie"
          value={overdue.length}
          hint={overdue.length ? "Wymagają działania" : "Wszystko w terminie"}
        />
        <Stat icon="receipt" tone="blue" label="Naliczone kary" value={money(penalties)} />
      </div>

      <div className="callout info">
        <Icon name="info" size={18} />
        <span>
          Gość ma <strong>3 dni</strong> na opłacenie rezerwacji. Po terminie możesz naliczyć karę
          (do 20%) lub anulować rezerwację bez kosztów. Nieopłacone rezerwacje są automatycznie
          anulowane 24 h przed zameldowaniem.
        </span>
      </div>

      <div className="segmented spaced">
        {(
          [
            ["all", `Wszystkie (${unpaid.length})`],
            ["overdue", `Po terminie (${overdue.length})`],
            ["upcoming", "W terminie"],
          ] as const
        ).map(([k, l]) => (
          <button key={k} className={filter === k ? "current" : ""} onClick={() => setFilter(k)}>
            {l}
          </button>
        ))}
      </div>

      <div className="unpaid-list">
        {shown.length === 0 && (
          <Empty
            icon="check"
            title="Brak zaległych płatności"
            text="Wszystkie rezerwacje w tej kategorii są opłacone."
          />
        )}
        {shown.map((b) => {
          const l = listingById(b.listingId)!;
          const due = dueInfo(b);
          return (
            <article key={b.id} className={`unpaid-card ${due.overdue ? "overdue" : ""}`}>
              <div className="unpaid-guest">
                <span className="avatar">{b.guestInitials}</span>
                <div>
                  <strong>{b.guestName}</strong>
                  <small>
                    #{b.id} · {guestsLabel(b.guests)}
                  </small>
                </div>
              </div>
              <div className="unpaid-stay">
                <strong>{l.title}</strong>
                <small>{formatRange(b.checkIn, b.checkOut)}</small>
              </div>
              <div className="unpaid-due">
                <span className={`pill ${due.overdue ? "red" : due.days <= 1 ? "amber" : "gray"}`}>
                  <Icon name="clock" size={12} />
                  {due.label}
                </span>
                <small>{b.reminders ? `Przypomnienia: ${b.reminders}` : "Bez przypomnień"}</small>
              </div>
              <div className="unpaid-amount">
                <strong>{money(b.total + (b.penalty ?? 0))}</strong>
                {b.penalty ? (
                  <small className="penalty">w tym kara {money(b.penalty)}</small>
                ) : (
                  <small>do zapłaty</small>
                )}
              </div>
              <div className="unpaid-actions">
                <button className="ghost-button small" onClick={() => remind(b)}>
                  <Icon name="bell" size={14} />
                  Przypomnij
                </button>
                <button
                  className="ghost-button small warn"
                  disabled={!due.overdue || !!b.penalty}
                  title={!due.overdue ? "Karę można naliczyć po terminie płatności" : undefined}
                  onClick={() => {
                    setPenaltyFor(b.id);
                    setPenaltyPct(10);
                  }}
                >
                  <Icon name="receipt" size={14} />
                  {b.penalty ? "Kara naliczona" : "Nalicz karę"}
                </button>
                <button
                  className="primary-button small"
                  onClick={() => {
                    setBooking(b.id, {
                      paid: true,
                      status: b.status === "pending" ? "confirmed" : b.status,
                    });
                    toast(`Rezerwacja ${b.id} oznaczona jako opłacona`);
                    notify({
                      icon: "check",
                      tone: "green",
                      title: "Płatność zaksięgowana",
                      text: `${b.guestName} – ${money(b.total + (b.penalty ?? 0))}`,
                      link: "reports",
                    });
                  }}
                >
                  <Icon name="check" size={14} />
                  Opłacona
                </button>
                <button
                  className="icon-only bordered"
                  aria-label="Czat z gościem"
                  title="Czat z gościem"
                  onClick={() =>
                    navigate(
                      `inbox/${openConversation(l, b.id, { name: b.guestName, initials: b.guestInitials, role: "Gość" })}`,
                    )
                  }
                >
                  <Icon name="chat" size={15} />
                </button>
                <button
                  className="icon-only bordered danger"
                  aria-label="Anuluj rezerwację"
                  title="Anuluj rezerwację"
                  onClick={() => setCancelFor(b.id)}
                >
                  <Icon name="close" size={15} />
                </button>
              </div>
            </article>
          );
        })}
      </div>

      {guestUnpaid.length > 0 && (
        <section className="panel guest-dues">
          <div className="panel-head">
            <h2>Twoje płatności jako gość</h2>
          </div>
          {guestUnpaid.map((b) => (
            <div key={b.id} className="guest-due">
              <Icon name="suitcase" size={17} />
              <span>
                <strong>{listingById(b.listingId)?.title}</strong>
                <small>
                  #{b.id} · {formatRange(b.checkIn, b.checkOut)}
                </small>
              </span>
              <strong>{money(b.total)}</strong>
              <button className="primary-button small" onClick={() => navigate("trips")}>
                Zapłać
              </button>
            </div>
          ))}
        </section>
      )}

      {target && (
        <Modal title="Nalicz karę za opóźnienie" onClose={() => setPenaltyFor(null)} size="sm">
          <p className="modal-text">
            Kara zostanie doliczona do rezerwacji <strong>{target.id}</strong>, a gość otrzyma
            powiadomienie z nową kwotą.
          </p>
          <div className="penalty-options">
            {[5, 10, 15, 20].map((p) => (
              <button
                key={p}
                className={penaltyPct === p ? "selected" : ""}
                onClick={() => setPenaltyPct(p)}
              >
                <strong>{p}%</strong>
                <small>{money((target.total * p) / 100)}</small>
              </button>
            ))}
          </div>
          <dl className="price-breakdown compact">
            <div>
              <dt>Kwota rezerwacji</dt>
              <dd>{money(target.total)}</dd>
            </div>
            <div className="alert-row">
              <dt>Kara ({penaltyPct}%)</dt>
              <dd>+{money((target.total * penaltyPct) / 100)}</dd>
            </div>
            <div className="total">
              <dt>Nowa kwota</dt>
              <dd>{money(target.total * (1 + penaltyPct / 100))}</dd>
            </div>
          </dl>
          <div className="modal-actions">
            <button className="ghost-button" onClick={() => setPenaltyFor(null)}>
              Anuluj
            </button>
            <button
              className="danger-button"
              onClick={() => {
                setBooking(target.id, { penalty: Math.round((target.total * penaltyPct) / 100) });
                setPenaltyFor(null);
                toast(`Naliczono karę ${penaltyPct}% dla ${target.guestName}`);
              }}
            >
              Nalicz karę
            </button>
          </div>
        </Modal>
      )}

      {cancelFor && (
        <Confirm
          title="Anulować nieopłaconą rezerwację?"
          danger
          confirmLabel="Anuluj rezerwację"
          onClose={() => setCancelFor(null)}
          onConfirm={() => {
            setBooking(cancelFor, { status: "cancelled" });
            toast("Rezerwacja anulowana – termin jest ponownie dostępny", "info");
          }}
          text="Gość otrzyma powiadomienie o anulowaniu z powodu braku płatności. Termin zostanie zwolniony w kalendarzu."
        />
      )}
    </AccountShell>
  );
}
