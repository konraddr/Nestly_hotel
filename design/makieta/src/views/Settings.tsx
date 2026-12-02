import { useState } from "react";
import { Settings as SettingsType } from "../data";
import { Icon, IconName } from "../icons";
import { navigate, Route } from "../router";
import { uid, useStore } from "../store";
import { AccountShell, Confirm, Modal, PageTitle, Switch } from "../components/ui";

const sections: { key: string; label: string; icon: IconName }[] = [
  { key: "profile", label: "Profil", icon: "user" },
  { key: "security", label: "Bezpieczeństwo", icon: "lock" },
  { key: "notifications", label: "Powiadomienia", icon: "bell" },
  { key: "payments", label: "Płatności i wypłaty", icon: "card" },
  { key: "preferences", label: "Preferencje", icon: "globe" },
];

export function Settings({ route, section = "profile" }: { route: Route; section?: string }) {
  const { settings, update, toast, reset } = useStore();
  const [profile, setProfile] = useState({
    name: settings.name,
    email: settings.email,
    phone: settings.phone,
    bio: settings.bio,
  });
  const [pw, setPw] = useState({ current: "", next: "", repeat: "" });
  const [sessions, setSessions] = useState([
    {
      id: "s1",
      device: "MacBook Pro · Chrome",
      place: "Warszawa",
      time: "Aktywna teraz",
      current: true,
    },
    {
      id: "s2",
      device: "iPhone 15 · Aplikacja Nestly",
      place: "Warszawa",
      time: "2 godz. temu",
      current: false,
    },
    { id: "s3", device: "Windows · Edge", place: "Kraków", time: "5 dni temu", current: false },
  ]);
  const [cardOpen, setCardOpen] = useState(false);
  const [card, setCard] = useState({ number: "", expiry: "", cvc: "" });
  const [iban, setIban] = useState(settings.payoutIban);
  const [resetOpen, setResetOpen] = useState(false);
  const current = sections.some((s) => s.key === section) ? section : "profile";

  const save = (patch: Partial<SettingsType>, message = "Zmiany zostały zapisane") => {
    update((s) => ({ ...s, settings: { ...s.settings, ...patch } }));
    toast(message);
  };
  const setNotify = (key: keyof SettingsType["notify"], value: boolean) =>
    update((s) => ({
      ...s,
      settings: { ...s.settings, notify: { ...s.settings.notify, [key]: value } },
    }));

  async function togglePush(value: boolean) {
    if (!value) return setNotify("push", false);
    if (!("Notification" in window))
      return toast("Ta przeglądarka nie obsługuje Web Push", "error");
    const permission = await Notification.requestPermission();
    if (permission === "granted") {
      setNotify("push", true);
      toast("Web Push włączone");
    } else toast("Przeglądarka zablokowała powiadomienia", "error");
  }

  function saveProfile() {
    if (profile.name.trim().length < 3) return toast("Podaj imię i nazwisko", "error");
    if (!/^\S+@\S+\.\S+$/.test(profile.email)) return toast("Podaj poprawny adres e-mail", "error");
    save({ ...profile, name: profile.name.trim() }, "Profil został zaktualizowany");
  }

  function changePassword() {
    if (!pw.current) return toast("Podaj obecne hasło", "error");
    if (pw.next.length < 8 || !/\d/.test(pw.next))
      return toast("Nowe hasło musi mieć min. 8 znaków i cyfrę", "error");
    if (pw.next !== pw.repeat) return toast("Hasła nie są identyczne", "error");
    setPw({ current: "", next: "", repeat: "" });
    toast("Hasło zostało zmienione");
  }

  function addCard() {
    const digits = card.number.replace(/\s/g, "");
    if (!/^\d{16}$/.test(digits)) return toast("Numer karty musi mieć 16 cyfr", "error");
    if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(card.expiry))
      return toast("Data ważności w formacie MM/RR", "error");
    if (!/^\d{3}$/.test(card.cvc)) return toast("Kod CVC musi mieć 3 cyfry", "error");
    const brand = digits.startsWith("4") ? "Visa" : digits.startsWith("5") ? "Mastercard" : "Karta";
    save(
      {
        methods: [
          ...settings.methods,
          {
            id: uid("pm"),
            brand,
            last4: digits.slice(-4),
            expires: card.expiry,
            isDefault: settings.methods.length === 0,
          },
        ],
      },
      "Karta została dodana",
    );
    setCard({ number: "", expiry: "", cvc: "" });
    setCardOpen(false);
  }

  const strength = [
    pw.next.length >= 8,
    /\d/.test(pw.next),
    /[A-Z]/.test(pw.next),
    /[^A-Za-z0-9]/.test(pw.next),
  ].filter(Boolean).length;

  return (
    <AccountShell route={route}>
      <PageTitle
        eyebrow="Konto"
        title="Ustawienia konta"
        text="Zarządzaj profilem, bezpieczeństwem, powiadomieniami i płatnościami."
      />
      <div className="settings">
        <nav className="settings-nav">
          {sections.map((s) => (
            <button
              key={s.key}
              className={current === s.key ? "current" : ""}
              onClick={() => navigate(`settings/${s.key}`)}
            >
              <Icon name={s.icon} size={16} />
              {s.label}
            </button>
          ))}
        </nav>

        <div className="settings-body">
          {current === "profile" && (
            <section className="panel">
              <div className="panel-head">
                <h2>Profil publiczny</h2>
                <span className="pill blue">
                  <Icon name="shield" size={12} />
                  Tożsamość zweryfikowana
                </span>
              </div>
              <div className="profile-photo">
                <span className="avatar xl">
                  {profile.name
                    .split(" ")
                    .map((p) => p[0])
                    .join("")
                    .slice(0, 2)
                    .toUpperCase()}
                </span>
                <div>
                  <strong>Zdjęcie profilowe</strong>
                  <small>Goście chętniej rezerwują u gospodarzy ze zdjęciem.</small>
                </div>
                <button
                  className="ghost-button small"
                  onClick={() =>
                    toast("Wgrywanie zdjęcia profilowego będzie dostępne wkrótce", "info")
                  }
                >
                  Zmień
                </button>
              </div>
              <div className="form-grid">
                <label className="field">
                  <span>Imię i nazwisko</span>
                  <input
                    value={profile.name}
                    onChange={(e) => setProfile({ ...profile, name: e.target.value })}
                  />
                </label>
                <label className="field">
                  <span>Telefon</span>
                  <input
                    value={profile.phone}
                    onChange={(e) => setProfile({ ...profile, phone: e.target.value })}
                  />
                </label>
                <label className="field span-2">
                  <span>E-mail</span>
                  <input
                    type="email"
                    value={profile.email}
                    onChange={(e) => setProfile({ ...profile, email: e.target.value })}
                  />
                </label>
                <label className="field span-2">
                  <span>O mnie</span>
                  <textarea
                    rows={3}
                    value={profile.bio}
                    onChange={(e) => setProfile({ ...profile, bio: e.target.value })}
                    maxLength={300}
                  />
                  <small>{profile.bio.length}/300</small>
                </label>
              </div>
              <div className="panel-foot">
                <button
                  className="ghost-button"
                  onClick={() =>
                    setProfile({
                      name: settings.name,
                      email: settings.email,
                      phone: settings.phone,
                      bio: settings.bio,
                    })
                  }
                >
                  Przywróć
                </button>
                <button className="primary-button" onClick={saveProfile}>
                  Zapisz zmiany
                </button>
              </div>
            </section>
          )}

          {current === "security" && (
            <>
              <section className="panel">
                <div className="panel-head">
                  <h2>Zmiana hasła</h2>
                </div>
                <div className="form-grid">
                  <label className="field span-2">
                    <span>Obecne hasło</span>
                    <input
                      type="password"
                      value={pw.current}
                      onChange={(e) => setPw({ ...pw, current: e.target.value })}
                      autoComplete="current-password"
                    />
                  </label>
                  <label className="field">
                    <span>Nowe hasło</span>
                    <input
                      type="password"
                      value={pw.next}
                      onChange={(e) => setPw({ ...pw, next: e.target.value })}
                      autoComplete="new-password"
                    />
                    <span className={`strength s${strength}`}>
                      <i />
                      <i />
                      <i />
                      <i />
                    </span>
                  </label>
                  <label className="field">
                    <span>Powtórz nowe hasło</span>
                    <input
                      type="password"
                      value={pw.repeat}
                      onChange={(e) => setPw({ ...pw, repeat: e.target.value })}
                      autoComplete="new-password"
                    />
                  </label>
                </div>
                <div className="panel-foot">
                  <button className="primary-button" onClick={changePassword}>
                    Zmień hasło
                  </button>
                </div>
              </section>
              <section className="panel">
                <div className="setting-row">
                  <div>
                    <strong>Weryfikacja dwuetapowa (2FA)</strong>
                    <small>
                      Kod SMS lub z aplikacji przy każdym logowaniu na nowym urządzeniu.
                    </small>
                  </div>
                  <Switch
                    label="2FA"
                    checked={settings.twoFactor}
                    onChange={(v) =>
                      save(
                        { twoFactor: v },
                        v ? "Weryfikacja dwuetapowa włączona" : "Weryfikacja dwuetapowa wyłączona",
                      )
                    }
                  />
                </div>
              </section>
              <section className="panel">
                <div className="panel-head">
                  <h2>Aktywne sesje</h2>
                  {sessions.length > 1 && (
                    <button
                      className="text-link"
                      onClick={() => {
                        setSessions(sessions.filter((s) => s.current));
                        toast("Wylogowano z pozostałych urządzeń");
                      }}
                    >
                      Wyloguj wszystkie inne
                    </button>
                  )}
                </div>
                {sessions.map((s) => (
                  <div key={s.id} className="session-row">
                    <Icon name={s.device.includes("iPhone") ? "smartphone" : "grid"} size={18} />
                    <span>
                      <strong>{s.device}</strong>
                      <small>
                        {s.place} · {s.time}
                      </small>
                    </span>
                    {s.current ? (
                      <span className="pill green">To urządzenie</span>
                    ) : (
                      <button
                        className="ghost-button small"
                        onClick={() => {
                          setSessions(sessions.filter((x) => x.id !== s.id));
                          toast("Sesja zakończona");
                        }}
                      >
                        Wyloguj
                      </button>
                    )}
                  </div>
                ))}
              </section>
            </>
          )}

          {current === "notifications" && (
            <>
              <section className="panel">
                <div className="panel-head">
                  <h2>Kanały</h2>
                </div>
                <div className="setting-row">
                  <div>
                    <strong>Web Push w przeglądarce</strong>
                    <small>
                      {"Notification" in window
                        ? `Status przeglądarki: ${Notification.permission === "granted" ? "zezwolono" : Notification.permission === "denied" ? "zablokowano" : "nie zapytano"}`
                        : "Niedostępne w tej przeglądarce"}
                    </small>
                  </div>
                  <Switch label="Web Push" checked={settings.notify.push} onChange={togglePush} />
                </div>
                <div className="setting-row">
                  <div>
                    <strong>E-mail</strong>
                    <small>{settings.email}</small>
                  </div>
                  <Switch
                    label="E-mail"
                    checked={settings.notify.email}
                    onChange={(v) => setNotify("email", v)}
                  />
                </div>
                <div className="setting-row">
                  <div>
                    <strong>SMS</strong>
                    <small>{settings.phone}</small>
                  </div>
                  <Switch
                    label="SMS"
                    checked={settings.notify.sms}
                    onChange={(v) => setNotify("sms", v)}
                  />
                </div>
              </section>
              <section className="panel">
                <div className="panel-head">
                  <h2>O czym informować</h2>
                </div>
                <div className="setting-row">
                  <div>
                    <strong>Rezerwacje i płatności</strong>
                    <small>Nowe rezerwacje, zmiany, zaległe płatności.</small>
                  </div>
                  <Switch
                    label="Rezerwacje"
                    checked={settings.notify.bookings}
                    onChange={(v) => setNotify("bookings", v)}
                  />
                </div>
                <div className="setting-row">
                  <div>
                    <strong>Wiadomości</strong>
                    <small>Nowe wiadomości od gości i gospodarzy.</small>
                  </div>
                  <Switch
                    label="Wiadomości"
                    checked={settings.notify.messages}
                    onChange={(v) => setNotify("messages", v)}
                  />
                </div>
                <div className="setting-row">
                  <div>
                    <strong>Oferty i inspiracje</strong>
                    <small>Promocje, rekomendacje AI Vibe, nowości.</small>
                  </div>
                  <Switch
                    label="Marketing"
                    checked={settings.notify.marketing}
                    onChange={(v) => setNotify("marketing", v)}
                  />
                </div>
              </section>
            </>
          )}

          {current === "payments" && (
            <>
              <section className="panel">
                <div className="panel-head">
                  <h2>Metody płatności</h2>
                  <button className="ghost-button small" onClick={() => setCardOpen(true)}>
                    <Icon name="plus" size={14} />
                    Dodaj kartę
                  </button>
                </div>
                {settings.methods.length === 0 && (
                  <p className="panel-empty">Brak zapisanych kart</p>
                )}
                {settings.methods.map((m) => (
                  <div key={m.id} className="method-row">
                    <span className={`card-logo ${m.brand.toLowerCase()}`}>
                      {m.brand === "Visa" ? "VISA" : m.brand === "Mastercard" ? "MC" : "CARD"}
                    </span>
                    <span>
                      <strong>
                        {m.brand} •••• {m.last4}
                      </strong>
                      <small>Ważna do {m.expires}</small>
                    </span>
                    {m.isDefault ? (
                      <span className="pill green">Domyślna</span>
                    ) : (
                      <button
                        className="text-link"
                        onClick={() =>
                          save(
                            {
                              methods: settings.methods.map((x) => ({
                                ...x,
                                isDefault: x.id === m.id,
                              })),
                            },
                            "Ustawiono domyślną kartę",
                          )
                        }
                      >
                        Ustaw jako domyślną
                      </button>
                    )}
                    <button
                      className="icon-only bordered danger"
                      aria-label="Usuń kartę"
                      onClick={() => {
                        const rest = settings.methods.filter((x) => x.id !== m.id);
                        save(
                          {
                            methods: rest.map((x, i) => ({
                              ...x,
                              isDefault: m.isDefault ? i === 0 : x.isDefault,
                            })),
                          },
                          "Karta została usunięta",
                        );
                      }}
                    >
                      <Icon name="trash" size={14} />
                    </button>
                  </div>
                ))}
              </section>
              <section className="panel">
                <div className="panel-head">
                  <h2>Wypłaty dla gospodarza</h2>
                </div>
                <div className="form-grid">
                  <label className="field span-2">
                    <span>Rachunek bankowy (IBAN)</span>
                    <input value={iban} onChange={(e) => setIban(e.target.value.toUpperCase())} />
                  </label>
                  <label className="field span-2">
                    <span>Harmonogram wypłat</span>
                    <select
                      value={settings.payoutSchedule}
                      onChange={(e) =>
                        save(
                          { payoutSchedule: e.target.value as SettingsType["payoutSchedule"] },
                          "Harmonogram wypłat zmieniony",
                        )
                      }
                    >
                      {(["Po zameldowaniu", "Co tydzień", "Co miesiąc"] as const).map((o) => (
                        <option key={o}>{o}</option>
                      ))}
                    </select>
                  </label>
                </div>
                <div className="panel-foot">
                  <button
                    className="primary-button"
                    disabled={iban === settings.payoutIban}
                    onClick={() => {
                      if (!/^PL\d{2}( ?\d{4}){6}$/.test(iban.trim()))
                        return toast("Podaj poprawny polski IBAN (PL + 26 cyfr)", "error");
                      save({ payoutIban: iban.trim() }, "Rachunek do wypłat zapisany");
                    }}
                  >
                    Zapisz rachunek
                  </button>
                </div>
              </section>
            </>
          )}

          {current === "preferences" && (
            <>
              <section className="panel">
                <div className="panel-head">
                  <h2>Język i waluta</h2>
                </div>
                <div className="form-grid">
                  <label className="field">
                    <span>Język</span>
                    <select
                      value={settings.language}
                      onChange={(e) => save({ language: e.target.value })}
                    >
                      {["Polski", "English", "Deutsch"].map((o) => (
                        <option key={o}>{o}</option>
                      ))}
                    </select>
                  </label>
                  <label className="field">
                    <span>Waluta</span>
                    <select
                      value={settings.currency}
                      onChange={(e) => save({ currency: e.target.value })}
                    >
                      {["PLN (zł)", "EUR (€)", "USD ($)"].map((o) => (
                        <option key={o}>{o}</option>
                      ))}
                    </select>
                  </label>
                </div>
              </section>
              <section className="panel danger-zone">
                <div className="setting-row">
                  <div>
                    <strong>Przywróć dane demonstracyjne</strong>
                    <small>
                      Usuwa zapisane w tej przeglądarce zmiany: rezerwacje, oferty, wiadomości i
                      ustawienia.
                    </small>
                  </div>
                  <button className="danger-button" onClick={() => setResetOpen(true)}>
                    Przywróć
                  </button>
                </div>
              </section>
            </>
          )}
        </div>
      </div>

      {cardOpen && (
        <Modal title="Dodaj kartę" onClose={() => setCardOpen(false)} size="sm">
          <div className="form-grid">
            <label className="field span-2">
              <span>Numer karty</span>
              <input
                inputMode="numeric"
                value={card.number}
                placeholder="1234 5678 9012 3456"
                onChange={(e) =>
                  setCard({
                    ...card,
                    number: e.target.value
                      .replace(/\D/g, "")
                      .slice(0, 16)
                      .replace(/(\d{4})(?=\d)/g, "$1 "),
                  })
                }
              />
            </label>
            <label className="field">
              <span>Ważna do</span>
              <input
                value={card.expiry}
                placeholder="MM/RR"
                onChange={(e) => {
                  const v = e.target.value.replace(/\D/g, "").slice(0, 4);
                  setCard({ ...card, expiry: v.length > 2 ? `${v.slice(0, 2)}/${v.slice(2)}` : v });
                }}
              />
            </label>
            <label className="field">
              <span>CVC</span>
              <input
                inputMode="numeric"
                value={card.cvc}
                placeholder="123"
                onChange={(e) =>
                  setCard({ ...card, cvc: e.target.value.replace(/\D/g, "").slice(0, 3) })
                }
              />
            </label>
          </div>
          <p className="muted-center">
            <Icon name="lock" size={13} /> Dane karty są szyfrowane. W wersji demo nie są nigdzie
            wysyłane.
          </p>
          <div className="modal-actions">
            <button className="ghost-button" onClick={() => setCardOpen(false)}>
              Anuluj
            </button>
            <button className="primary-button" onClick={addCard}>
              Dodaj kartę
            </button>
          </div>
        </Modal>
      )}
      {resetOpen && (
        <Confirm
          title="Przywrócić dane demonstracyjne?"
          danger
          confirmLabel="Przywróć"
          onClose={() => setResetOpen(false)}
          onConfirm={() => {
            reset();
            toast("Przywrócono dane demonstracyjne", "info");
            navigate("");
          }}
          text="Wszystkie zmiany zapisane w tej przeglądarce zostaną usunięte."
        />
      )}
    </AccountShell>
  );
}
