import { useState } from "react";
import { formatDate } from "../data";
import { Icon } from "../icons";
import { navigate, Route } from "../router";
import { useStore } from "../store";
import { permissionGroups, StaffMember } from "../team";
import { AccountShell, Confirm, Empty, RoleBadge } from "../components/ui";
import { PropertyPicker, RolePicker, staffStatus } from "./Team";

export function StaffProfile({ route, id }: { route: Route; id: string }) {
  const { staff, roles, titles, listings, audit, actor, update, toast, can, log } = useStore();
  const member = staff.find((m) => m.id === id);
  const [draft, setDraft] = useState<StaffMember | undefined>(member);
  const [customTitle, setCustomTitle] = useState("");
  const [useCustom, setUseCustom] = useState(false);
  const [removeOpen, setRemoveOpen] = useState(false);

  if (!member || !draft) {
    return (
      <AccountShell route={route}>
        <Empty
          icon="users"
          title="Nie znaleziono pracownika"
          action={<button onClick={() => navigate("team")}>Wróć do zespołu</button>}
        />
      </AccountShell>
    );
  }

  const canManage = can("staff.manage");
  const isSelf = member.id === actor.id;
  const locked = !!member.owner;
  const role = roles.find((r) => r.id === draft.roleId);
  const owned = listings.filter((l) => l.ownedByMe);
  const finalTitle = useCustom ? customTitle.trim() : draft.title;
  const dirty =
    finalTitle !== member.title ||
    draft.roleId !== member.roleId ||
    draft.note !== member.note ||
    draft.phone !== member.phone ||
    JSON.stringify([...draft.properties].sort()) !== JSON.stringify([...member.properties].sort());
  const activity = audit
    .filter((a) => a.actor === member.name || a.target.includes(member.name))
    .slice(0, 8);

  const patch = (p: Partial<StaffMember>) =>
    update((s) => ({ ...s, staff: s.staff.map((m) => (m.id === member.id ? { ...m, ...p } : m)) }));

  function save() {
    if (!draft) return;
    if (useCustom && finalTitle.length < 3)
      return toast("Własny tytuł musi mieć min. 3 znaki", "error");
    const changes: string[] = [];
    if (finalTitle !== member!.title) changes.push(`tytuł: ${finalTitle || "brak"}`);
    if (draft.roleId !== member!.roleId)
      changes.push(`rola: ${roles.find((r) => r.id === draft.roleId)?.name}`);
    if (JSON.stringify(draft.properties) !== JSON.stringify(member!.properties))
      changes.push(`obiekty: ${draft.properties.length || "wszystkie"}`);
    update((s) => ({
      ...s,
      titles:
        useCustom && finalTitle && !s.titles.includes(finalTitle)
          ? [...s.titles, finalTitle]
          : s.titles,
      staff: s.staff.map((m) => (m.id === member!.id ? { ...draft, title: finalTitle } : m)),
    }));
    if (finalTitle !== member!.title)
      log("nadał(a) tytuł", `${member!.name} → ${finalTitle || "brak"}`, "green");
    if (draft.roleId !== member!.roleId)
      log(
        "zmienił(a) rolę",
        `${member!.name} → ${roles.find((r) => r.id === draft.roleId)?.name}`,
        "amber",
      );
    else if (changes.length)
      log("zaktualizował(a) profil", `${member!.name} (${changes.join(", ")})`, "blue");
    setDraft({ ...draft, title: finalTitle });
    setUseCustom(false);
    setCustomTitle("");
    toast("Profil pracownika zapisany");
  }

  function setStatus(status: StaffMember["status"]) {
    patch({
      status,
      lastActive:
        status === "active" && member!.status === "invited" ? "Teraz" : member!.lastActive,
    });
    setDraft({ ...draft!, status });
    log(
      status === "suspended" ? "zawiesił(a) konto pracownika" : "aktywował(a) konto pracownika",
      member!.name,
      status === "suspended" ? "coral" : "green",
    );
    toast(
      status === "suspended"
        ? "Konto zawieszone – pracownik stracił dostęp"
        : "Konto pracownika jest aktywne",
      status === "suspended" ? "info" : "success",
    );
  }

  function previewAs() {
    update((s) => ({ ...s, currentStaffId: member!.id }));
    toast(`Przeglądasz aplikację jako ${member!.name}`, "info");
    navigate(role?.permissions.includes("listings.view") ? "host" : "");
  }

  return (
    <AccountShell route={route}>
      <button className="back-link" onClick={() => navigate("team")}>
        <Icon name="left" size={16} />
        Zespół i role
      </button>

      <section className={`staff-hero tone-${role?.color ?? "gray"}`}>
        <span className={`avatar xl tone-${role?.color ?? "gray"}`}>{member.initials}</span>
        <div className="staff-hero-info">
          <div className="staff-hero-name">
            <h1>{member.name}</h1>
            {member.owner && (
              <span className="pill amber">
                <Icon name="crown" size={12} />
                Właściciel konta
              </span>
            )}
            <span className={`pill ${staffStatus[member.status].tone}`}>
              <i />
              {staffStatus[member.status].label}
            </span>
          </div>
          <p className="staff-title">{member.title || "Brak tytułu"}</p>
          <div className="staff-meta">
            <RoleBadge role={roles.find((r) => r.id === member.roleId)} />
            <span>
              <Icon name="mail" size={14} />
              {member.email}
            </span>
            {member.phone && (
              <span>
                <Icon name="phone" size={14} />
                {member.phone}
              </span>
            )}
            <span>
              <Icon name="clock" size={14} />
              Ostatnio: {member.lastActive}
            </span>
            <span>
              <Icon name="calendar" size={14} />W zespole od{" "}
              {formatDate(member.joinedAt, { month: "long", year: "numeric" })}
            </span>
          </div>
        </div>
        <div className="staff-hero-actions">
          {!isSelf && member.status === "active" && can("platform.admin") && (
            <button className="ghost-button" onClick={previewAs}>
              <Icon name="eye" size={16} />
              Podgląd jako pracownik
            </button>
          )}
          {member.status === "invited" && canManage && (
            <button
              className="ghost-button"
              onClick={() => {
                log("ponowił(a) zaproszenie", member.name, "blue");
                toast(`Zaproszenie wysłane ponownie na ${member.email}`);
              }}
            >
              <Icon name="send" size={16} />
              Wyślij ponownie
            </button>
          )}
        </div>
      </section>

      <div className="staff-layout">
        <div>
          <section className="panel">
            <div className="panel-head">
              <h2>Tytuł</h2>
              <span className="muted small">Widoczny w profilu i w czacie z gośćmi</span>
            </div>
            <div className="title-options">
              {titles.map((t) => (
                <button
                  key={t}
                  disabled={!canManage}
                  className={!useCustom && draft.title === t ? "selected" : ""}
                  onClick={() => {
                    setUseCustom(false);
                    setDraft({ ...draft, title: t });
                  }}
                >
                  <Icon name="crown" size={13} />
                  {t}
                </button>
              ))}
              <button
                disabled={!canManage}
                className={!useCustom && !draft.title ? "selected" : ""}
                onClick={() => {
                  setUseCustom(false);
                  setDraft({ ...draft, title: "" });
                }}
              >
                Bez tytułu
              </button>
              <button
                disabled={!canManage}
                className={useCustom ? "selected dashed" : "dashed"}
                onClick={() => setUseCustom(true)}
              >
                <Icon name="plus" size={13} />
                Własny tytuł
              </button>
            </div>
            {useCustom && (
              <label className="field custom-title">
                <span>Własny tytuł (zostanie dodany do biblioteki)</span>
                <input
                  autoFocus
                  value={customTitle}
                  onChange={(e) => setCustomTitle(e.target.value)}
                  placeholder="np. Ambasador marki"
                  maxLength={40}
                />
              </label>
            )}
          </section>

          <section className="panel">
            <div className="panel-head">
              <h2>Rola i dostęp</h2>
              {locked && (
                <span className="pill amber">
                  <Icon name="lock" size={12} />
                  Rola właściciela jest zablokowana
                </span>
              )}
            </div>
            {isSelf && !locked && (
              <div className="callout info">
                <Icon name="info" size={18} />
                <span>Nie możesz zmienić własnej roli. Poproś o to innego administratora.</span>
              </div>
            )}
            <RolePicker
              roles={roles}
              value={draft.roleId}
              disabled={!canManage || locked || isSelf}
              onChange={(roleId) => setDraft({ ...draft, roleId })}
            />
            <PropertyPicker
              listings={owned}
              value={draft.properties}
              disabled={!canManage || locked}
              onChange={(properties) => setDraft({ ...draft, properties })}
            />
          </section>

          <section className="panel">
            <div className="panel-head">
              <h2>Dane i notatki</h2>
            </div>
            <div className="form-grid">
              <label className="field">
                <span>Telefon</span>
                <input
                  value={draft.phone}
                  disabled={!canManage}
                  onChange={(e) => setDraft({ ...draft, phone: e.target.value })}
                  placeholder="+48 …"
                />
              </label>
              <div className="field">
                <span>Języki</span>
                <div className="lang-list">
                  {member.languages.map((l) => (
                    <span key={l} className="pill gray">
                      {l}
                    </span>
                  ))}
                </div>
              </div>
              <label className="field span-2">
                <span>Notatka wewnętrzna</span>
                <textarea
                  rows={3}
                  value={draft.note}
                  disabled={!canManage}
                  onChange={(e) => setDraft({ ...draft, note: e.target.value })}
                  placeholder="Widoczna tylko dla administratorów"
                />
              </label>
            </div>
          </section>

          {canManage && (
            <div className="sticky-save">
              <span className="muted small">
                {dirty ? "Masz niezapisane zmiany" : "Wszystkie zmiany zapisane"}
              </span>
              <button
                className="ghost-button"
                disabled={!dirty}
                onClick={() => {
                  setDraft(member);
                  setUseCustom(false);
                }}
              >
                Odrzuć
              </button>
              <button className="primary-button" disabled={!dirty} onClick={save}>
                Zapisz zmiany
              </button>
            </div>
          )}
        </div>

        <aside>
          <section className="panel">
            <div className="panel-head">
              <h2>Uprawnienia roli</h2>
              <RoleBadge role={role} />
            </div>
            <div className="effective-perms">
              {permissionGroups.map((g) => (
                <div key={g.label}>
                  <p>
                    <Icon name={g.icon} size={13} />
                    {g.label}
                  </p>
                  {g.items.map((i) => {
                    const on = !!role?.permissions.includes(i.key);
                    return (
                      <span key={i.key} className={on ? "on" : "off"}>
                        <Icon name={on ? "check" : "close"} size={13} />
                        {i.label}
                      </span>
                    );
                  })}
                </div>
              ))}
            </div>
          </section>

          <section className="panel">
            <div className="panel-head">
              <h2>Aktywność</h2>
            </div>
            {activity.length === 0 ? (
              <p className="panel-empty">Brak zarejestrowanych działań</p>
            ) : (
              <ul className="audit-list compact">
                {activity.map((a) => (
                  <li key={a.id}>
                    <i className={`tone-${a.tone}`} />
                    <span>
                      <strong>{a.actor}</strong> {a.action} <b>{a.target}</b>
                      <small>{a.time}</small>
                    </span>
                  </li>
                ))}
              </ul>
            )}
          </section>

          {canManage && !locked && !isSelf && (
            <section className="panel danger-zone">
              <div className="panel-head">
                <h2>Strefa zagrożenia</h2>
              </div>
              <div className="danger-actions">
                {member.status === "suspended" ? (
                  <button className="ghost-button" onClick={() => setStatus("active")}>
                    <Icon name="play" size={15} />
                    Przywróć dostęp
                  </button>
                ) : (
                  <button className="ghost-button warn" onClick={() => setStatus("suspended")}>
                    <Icon name="pause" size={15} />
                    Zawieś konto
                  </button>
                )}
                <button className="ghost-button danger" onClick={() => setRemoveOpen(true)}>
                  <Icon name="trash" size={15} />
                  Usuń z zespołu
                </button>
              </div>
            </section>
          )}
        </aside>
      </div>

      {removeOpen && (
        <Confirm
          title={`Usunąć ${member.name} z zespołu?`}
          danger
          confirmLabel="Usuń z zespołu"
          onClose={() => setRemoveOpen(false)}
          onConfirm={() => {
            update((s) => ({ ...s, staff: s.staff.filter((m) => m.id !== member.id) }));
            log("usunął(a) z zespołu", member.name, "coral");
            toast("Pracownik usunięty z zespołu", "info");
            navigate("team");
          }}
          text="Pracownik natychmiast straci dostęp do paneli. Historia jego działań pozostanie w dzienniku zdarzeń."
        />
      )}
    </AccountShell>
  );
}
