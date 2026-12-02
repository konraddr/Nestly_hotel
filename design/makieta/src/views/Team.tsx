import { useState } from "react";
import { isoDay } from "../data";
import { Icon } from "../icons";
import { navigate, Route } from "../router";
import { uid, useStore } from "../store";
import { Permission, permissionGroups, Role, roleColors, StaffMember } from "../team";
import { AccountShell, Confirm, Empty, Modal, PageTitle, RoleBadge, Stat } from "../components/ui";

type Tab = "members" | "roles" | "titles";

export const staffStatus: Record<StaffMember["status"], { label: string; tone: string }> = {
  active: { label: "Aktywny", tone: "green" },
  invited: { label: "Zaproszony", tone: "blue" },
  suspended: { label: "Zawieszony", tone: "red" },
};

export function initialsOf(name: string) {
  return (
    name
      .trim()
      .split(/\s+/)
      .map((p) => p[0])
      .join("")
      .slice(0, 2)
      .toUpperCase() || "?"
  );
}

export function Team({ route, tab: initialTab }: { route: Route; tab?: string }) {
  const { staff, roles, titles, listings, update, toast, can, log } = useStore();
  const tab: Tab = initialTab === "roles" || initialTab === "titles" ? initialTab : "members";
  const canManage = can("staff.manage");
  const canRoles = can("roles.manage");

  const [query, setQuery] = useState("");
  const [roleFilter, setRoleFilter] = useState("all");
  const [inviteOpen, setInviteOpen] = useState(false);
  const [invite, setInvite] = useState({
    name: "",
    email: "",
    title: titles[3] ?? "",
    roleId: "reception",
    properties: [] as number[],
  });

  const [editingRole, setEditingRole] = useState<Role | null>(null);
  const [deleteRole, setDeleteRole] = useState<Role | null>(null);

  const [newTitle, setNewTitle] = useState("");
  const [renaming, setRenaming] = useState<{ from: string; to: string } | null>(null);
  const [deleteTitle, setDeleteTitle] = useState<string | null>(null);

  const owned = listings.filter((l) => l.ownedByMe);
  const members = staff.filter((m) => {
    if (roleFilter !== "all" && m.roleId !== roleFilter) return false;
    return `${m.name} ${m.email} ${m.title}`.toLowerCase().includes(query.toLowerCase());
  });

  function sendInvite() {
    if (invite.name.trim().length < 3) return toast("Podaj imię i nazwisko", "error");
    if (!/^\S+@\S+\.\S+$/.test(invite.email)) return toast("Podaj poprawny adres e-mail", "error");
    if (staff.some((m) => m.email.toLowerCase() === invite.email.toLowerCase()))
      return toast("Ten adres e-mail jest już w zespole", "error");
    const member: StaffMember = {
      id: uid("st-"),
      name: invite.name.trim(),
      initials: initialsOf(invite.name),
      email: invite.email.trim(),
      phone: "",
      title: invite.title,
      roleId: invite.roleId,
      properties: invite.properties,
      status: "invited",
      joinedAt: isoDay(0),
      lastActive: "Nie zalogowano",
      languages: ["Polski"],
      note: "",
    };
    update((s) => ({ ...s, staff: [...s.staff, member] }));
    log(
      "zaprosił(a) pracownika",
      `${member.name} (${roles.find((r) => r.id === member.roleId)?.name})`,
      "blue",
    );
    toast(`Zaproszenie wysłane na ${member.email}`);
    setInviteOpen(false);
    setInvite({ name: "", email: "", title: titles[3] ?? "", roleId: "reception", properties: [] });
  }

  function saveRole(role: Role) {
    if (role.name.trim().length < 3) return toast("Nazwa roli musi mieć min. 3 znaki", "error");
    if (
      roles.some((r) => r.id !== role.id && r.name.toLowerCase() === role.name.trim().toLowerCase())
    )
      return toast("Rola o tej nazwie już istnieje", "error");
    if (!role.permissions.length) return toast("Wybierz co najmniej jedno uprawnienie", "error");
    const exists = roles.some((r) => r.id === role.id);
    update((s) => ({
      ...s,
      roles: exists
        ? s.roles.map((r) => (r.id === role.id ? { ...role, name: role.name.trim() } : r))
        : [...s.roles, { ...role, name: role.name.trim() }],
    }));
    log(exists ? "zmienił(a) uprawnienia roli" : "utworzył(a) rolę", role.name.trim(), "amber");
    toast(exists ? "Rola została zaktualizowana" : "Utworzono nową rolę");
    setEditingRole(null);
  }

  function addTitle(e: React.FormEvent) {
    e.preventDefault();
    const t = newTitle.trim();
    if (t.length < 3) return toast("Tytuł musi mieć min. 3 znaki", "error");
    if (titles.some((x) => x.toLowerCase() === t.toLowerCase()))
      return toast("Taki tytuł już istnieje", "error");
    update((s) => ({ ...s, titles: [...s.titles, t] }));
    log("dodał(a) tytuł", t, "green");
    setNewTitle("");
    toast("Dodano tytuł");
  }

  function renameTitle() {
    if (!renaming) return;
    const to = renaming.to.trim();
    if (to.length < 3) return toast("Tytuł musi mieć min. 3 znaki", "error");
    if (to !== renaming.from && titles.some((x) => x.toLowerCase() === to.toLowerCase()))
      return toast("Taki tytuł już istnieje", "error");
    update((s) => ({
      ...s,
      titles: s.titles.map((x) => (x === renaming.from ? to : x)),
      staff: s.staff.map((m) => (m.title === renaming.from ? { ...m, title: to } : m)),
    }));
    log("zmienił(a) nazwę tytułu", `${renaming.from} → ${to}`, "amber");
    setRenaming(null);
    toast("Tytuł zaktualizowany u wszystkich pracowników");
  }

  const tabs: [Tab, string, number][] = [
    ["members", "Pracownicy", staff.length],
    ["roles", "Role i uprawnienia", roles.length],
    ["titles", "Tytuły", titles.length],
  ];

  return (
    <AccountShell route={route}>
      <PageTitle
        eyebrow="Organizacja"
        title="Zespół i role"
        text="Zapraszaj pracowników, nadawaj im role z konkretnymi uprawnieniami i tytuły widoczne w profilu."
        actions={
          tab === "members" ? (
            <button
              className="primary-button"
              disabled={!canManage}
              title={canManage ? undefined : "Brak uprawnień: Zarządzanie pracownikami"}
              onClick={() => setInviteOpen(true)}
            >
              <Icon name="plus" size={16} />
              Zaproś pracownika
            </button>
          ) : tab === "roles" ? (
            <button
              className="primary-button"
              disabled={!canRoles}
              title={canRoles ? undefined : "Brak uprawnień: Role i tytuły"}
              onClick={() =>
                setEditingRole({
                  id: uid("role-"),
                  name: "",
                  description: "",
                  color: "blue",
                  permissions: ["bookings.view"],
                })
              }
            >
              <Icon name="plus" size={16} />
              Nowa rola
            </button>
          ) : undefined
        }
      />

      <div className="stats-grid">
        <Stat
          icon="users"
          tone="blue"
          label="Członkowie zespołu"
          value={staff.length}
          hint={`${staff.filter((m) => m.status === "active").length} aktywnych`}
        />
        <Stat
          icon="mail"
          tone="amber"
          label="Oczekujące zaproszenia"
          value={staff.filter((m) => m.status === "invited").length}
        />
        <Stat
          icon="shield"
          tone="coral"
          label="Role"
          value={roles.length}
          hint={`${roles.filter((r) => !r.system).length} własnych`}
        />
        <Stat icon="crown" tone="green" label="Tytuły" value={titles.length} />
      </div>

      {!canManage && (
        <div className="callout info">
          <Icon name="eye" size={18} />
          <span>
            Masz dostęp tylko do podglądu zespołu. Zmiany ról i tytułów może wprowadzać
            administrator.
          </span>
        </div>
      )}

      <div className="tabs">
        {tabs.map(([key, label, count]) => (
          <button
            key={key}
            className={tab === key ? "current" : ""}
            onClick={() => navigate(key === "members" ? "team" : `team/${key}`)}
          >
            {label}
            <b>{count}</b>
          </button>
        ))}
      </div>

      {tab === "members" && (
        <section className="panel">
          <div className="panel-head team-toolbar">
            <label className="inbox-search">
              <Icon name="search" size={16} />
              <input
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                placeholder="Szukaj po imieniu, e-mailu lub tytule"
              />
            </label>
            <div className="segmented small">
              <button
                className={roleFilter === "all" ? "current" : ""}
                onClick={() => setRoleFilter("all")}
              >
                Wszystkie
              </button>
              {roles.map((r) => (
                <button
                  key={r.id}
                  className={roleFilter === r.id ? "current" : ""}
                  onClick={() => setRoleFilter(r.id)}
                >
                  {r.name}
                </button>
              ))}
            </div>
          </div>
          {members.length === 0 ? (
            <Empty icon="users" title="Brak pracowników spełniających kryteria" />
          ) : (
            <div className="table staff-table">
              <div className="table-row head">
                <span>Pracownik</span>
                <span>Tytuł</span>
                <span>Rola</span>
                <span>Obiekty</span>
                <span>Status</span>
                <span />
              </div>
              {members.map((m) => {
                const role = roles.find((r) => r.id === m.roleId);
                return (
                  <button
                    className="table-row clickable"
                    key={m.id}
                    onClick={() => navigate(`staff/${m.id}`)}
                  >
                    <span className="person">
                      <span className={`avatar sm tone-${role?.color ?? "gray"}`}>
                        {m.initials}
                      </span>
                      <span>
                        <strong>
                          {m.name}
                          {m.owner && <Icon name="crown" size={12} className="owner-crown" />}
                        </strong>
                        <small>{m.email}</small>
                      </span>
                    </span>
                    <span className="truncate">
                      {m.title || <em className="muted">Brak tytułu</em>}
                    </span>
                    <span>
                      <RoleBadge role={role} />
                    </span>
                    <span className="muted">
                      {m.properties.length
                        ? `${m.properties.length} z ${owned.length}`
                        : "Wszystkie"}
                    </span>
                    <span>
                      <span className={`pill ${staffStatus[m.status].tone}`}>
                        <i />
                        {staffStatus[m.status].label}
                      </span>
                    </span>
                    <span className="row-actions">
                      <Icon name="right" size={16} />
                    </span>
                  </button>
                );
              })}
            </div>
          )}
        </section>
      )}

      {tab === "roles" && (
        <div className="role-grid">
          {roles.map((r) => {
            const count = staff.filter((m) => m.roleId === r.id).length;
            return (
              <article key={r.id} className={`role-card tone-${r.color}`}>
                <div className="role-card-head">
                  <span className="role-icon">
                    <Icon name={r.system ? "shield" : "users"} size={18} />
                  </span>
                  <div>
                    <h3>{r.name}</h3>
                    <small>
                      {count} {count === 1 ? "osoba" : "osób"}
                      {r.system && " · rola systemowa"}
                    </small>
                  </div>
                </div>
                <p>{r.description || "Brak opisu"}</p>
                <div className="perm-chips">
                  {permissionGroups.map((g) => {
                    const n = g.items.filter((i) => r.permissions.includes(i.key)).length;
                    return n ? (
                      <span key={g.label} className="perm-chip">
                        <Icon name={g.icon} size={12} />
                        {g.label} {n}/{g.items.length}
                      </span>
                    ) : null;
                  })}
                </div>
                <div className="avatar-stack">
                  {staff
                    .filter((m) => m.roleId === r.id)
                    .slice(0, 5)
                    .map((m) => (
                      <span key={m.id} className={`avatar sm tone-${r.color}`} title={m.name}>
                        {m.initials}
                      </span>
                    ))}
                </div>
                <div className="role-card-actions">
                  <button
                    className="ghost-button small"
                    disabled={!canRoles || r.system}
                    title={r.system ? "Rola systemowa ma zawsze pełny dostęp" : undefined}
                    onClick={() => setEditingRole({ ...r, permissions: [...r.permissions] })}
                  >
                    <Icon name="edit" size={14} />
                    Edytuj uprawnienia
                  </button>
                  {!r.system && (
                    <button
                      className="icon-only bordered danger"
                      aria-label="Usuń rolę"
                      disabled={!canRoles}
                      onClick={() => setDeleteRole(r)}
                    >
                      <Icon name="trash" size={14} />
                    </button>
                  )}
                </div>
              </article>
            );
          })}
        </div>
      )}

      {tab === "titles" && (
        <section className="panel">
          <div className="panel-head">
            <div>
              <h2>Biblioteka tytułów</h2>
              <p className="muted small no-margin">
                Tytuł opisuje stanowisko i jest widoczny dla gości w czacie. Nie zmienia uprawnień –
                za nie odpowiada rola.
              </p>
            </div>
          </div>
          {canRoles && (
            <form className="title-add" onSubmit={addTitle}>
              <input
                value={newTitle}
                onChange={(e) => setNewTitle(e.target.value)}
                placeholder="Nowy tytuł, np. Kierownik zmiany"
                maxLength={40}
              />
              <button className="primary-button" disabled={!newTitle.trim()}>
                <Icon name="plus" size={16} />
                Dodaj tytuł
              </button>
            </form>
          )}
          <div className="title-list">
            {titles.map((t) => {
              const holders = staff.filter((m) => m.title === t);
              return (
                <div className="title-row" key={t}>
                  <span className="title-icon">
                    <Icon name="crown" size={15} />
                  </span>
                  {renaming?.from === t ? (
                    <form
                      className="title-rename"
                      onSubmit={(e) => {
                        e.preventDefault();
                        renameTitle();
                      }}
                    >
                      <input
                        autoFocus
                        value={renaming.to}
                        onChange={(e) => setRenaming({ ...renaming, to: e.target.value })}
                        maxLength={40}
                      />
                      <button className="icon-only bordered" aria-label="Zapisz">
                        <Icon name="check" size={14} />
                      </button>
                      <button
                        type="button"
                        className="icon-only bordered"
                        aria-label="Anuluj"
                        onClick={() => setRenaming(null)}
                      >
                        <Icon name="close" size={14} />
                      </button>
                    </form>
                  ) : (
                    <span className="title-name">
                      <strong>{t}</strong>
                      <small>
                        {holders.length
                          ? holders.map((h) => h.name).join(", ")
                          : "Nikt nie ma tego tytułu"}
                      </small>
                    </span>
                  )}
                  <span className="pill gray">{holders.length}</span>
                  {canRoles && renaming?.from !== t && (
                    <div className="row-actions">
                      <button
                        className="icon-only bordered"
                        aria-label="Zmień nazwę"
                        onClick={() => setRenaming({ from: t, to: t })}
                      >
                        <Icon name="edit" size={14} />
                      </button>
                      <button
                        className="icon-only bordered danger"
                        aria-label="Usuń tytuł"
                        onClick={() => setDeleteTitle(t)}
                      >
                        <Icon name="trash" size={14} />
                      </button>
                    </div>
                  )}
                </div>
              );
            })}
          </div>
        </section>
      )}

      {inviteOpen && (
        <Modal title="Zaproś pracownika" onClose={() => setInviteOpen(false)}>
          <div className="form-grid">
            <label className="field">
              <span>Imię i nazwisko</span>
              <input
                value={invite.name}
                onChange={(e) => setInvite({ ...invite, name: e.target.value })}
                placeholder="np. Jan Kowalski"
              />
            </label>
            <label className="field">
              <span>E-mail służbowy</span>
              <input
                type="email"
                value={invite.email}
                onChange={(e) => setInvite({ ...invite, email: e.target.value })}
                placeholder="jan@firma.pl"
              />
            </label>
            <label className="field span-2">
              <span>Tytuł</span>
              <select
                value={invite.title}
                onChange={(e) => setInvite({ ...invite, title: e.target.value })}
              >
                <option value="">Bez tytułu</option>
                {titles.map((t) => (
                  <option key={t}>{t}</option>
                ))}
              </select>
            </label>
          </div>
          <RolePicker
            roles={roles}
            value={invite.roleId}
            onChange={(roleId) => setInvite({ ...invite, roleId })}
          />
          <PropertyPicker
            listings={owned}
            value={invite.properties}
            onChange={(properties) => setInvite({ ...invite, properties })}
          />
          <div className="modal-actions">
            <button className="ghost-button" onClick={() => setInviteOpen(false)}>
              Anuluj
            </button>
            <button className="primary-button" onClick={sendInvite}>
              <Icon name="send" size={15} />
              Wyślij zaproszenie
            </button>
          </div>
        </Modal>
      )}

      {editingRole && (
        <RoleEditor
          role={editingRole}
          isNew={!roles.some((r) => r.id === editingRole.id)}
          onClose={() => setEditingRole(null)}
          onSave={saveRole}
        />
      )}

      {deleteRole && (
        <Confirm
          title={`Usunąć rolę „${deleteRole.name}”?`}
          danger
          confirmLabel="Usuń rolę"
          onClose={() => setDeleteRole(null)}
          onConfirm={() => {
            const fallback =
              roles.find((r) => r.id === "housekeeping")?.id ?? roles[roles.length - 1].id;
            update((s) => ({
              ...s,
              roles: s.roles.filter((r) => r.id !== deleteRole.id),
              staff: s.staff.map((m) =>
                m.roleId === deleteRole.id ? { ...m, roleId: fallback } : m,
              ),
            }));
            log("usunął(a) rolę", deleteRole.name, "coral");
            toast("Rola usunięta", "info");
          }}
          text={(() => {
            const n = staff.filter((m) => m.roleId === deleteRole.id).length;
            return n
              ? `${n} ${n === 1 ? "pracownik otrzyma" : "pracowników otrzyma"} rolę z najmniejszymi uprawnieniami (Housekeeping).`
              : "Żaden pracownik nie ma tej roli.";
          })()}
        />
      )}

      {deleteTitle && (
        <Confirm
          title={`Usunąć tytuł „${deleteTitle}”?`}
          danger
          confirmLabel="Usuń tytuł"
          onClose={() => setDeleteTitle(null)}
          onConfirm={() => {
            update((s) => ({
              ...s,
              titles: s.titles.filter((t) => t !== deleteTitle),
              staff: s.staff.map((m) => (m.title === deleteTitle ? { ...m, title: "" } : m)),
            }));
            log("usunął(a) tytuł", deleteTitle, "coral");
            toast("Tytuł usunięty", "info");
          }}
          text="Pracownicy z tym tytułem pozostaną bez tytułu. Ich rola i uprawnienia nie zmienią się."
        />
      )}
    </AccountShell>
  );
}

export function RolePicker({
  roles,
  value,
  onChange,
  disabled,
}: {
  roles: Role[];
  value: string;
  onChange: (id: string) => void;
  disabled?: boolean;
}) {
  return (
    <fieldset className="choice-group role-picker" disabled={disabled}>
      <legend>Rola</legend>
      {roles.map((r) => (
        <label key={r.id} className={value === r.id ? "checked" : ""}>
          <input type="radio" checked={value === r.id} onChange={() => onChange(r.id)} />
          <span>
            <strong>
              <span className={`dot tone-${r.color}`} />
              {r.name}
            </strong>
            <small>
              {r.description} · {r.permissions.length} uprawnień
            </small>
          </span>
        </label>
      ))}
    </fieldset>
  );
}

export function PropertyPicker({
  listings,
  value,
  onChange,
  disabled,
}: {
  listings: { id: number; title: string; images: string[]; location: string }[];
  value: number[];
  onChange: (ids: number[]) => void;
  disabled?: boolean;
}) {
  const all = value.length === 0;
  return (
    <fieldset className="choice-group property-picker" disabled={disabled}>
      <legend>Dostęp do obiektów</legend>
      <label className={all ? "checked" : ""}>
        <input
          type="checkbox"
          checked={all}
          onChange={() => onChange(all ? listings.slice(0, 1).map((l) => l.id) : [])}
        />
        <span>
          <strong>Wszystkie obiekty</strong>
          <small>Również te dodane w przyszłości</small>
        </span>
      </label>
      {!all &&
        listings.map((l) => (
          <label key={l.id} className={value.includes(l.id) ? "checked" : ""}>
            <input
              type="checkbox"
              checked={value.includes(l.id)}
              onChange={() => {
                const next = value.includes(l.id)
                  ? value.filter((x) => x !== l.id)
                  : [...value, l.id];
                onChange(next.length ? next : value);
              }}
            />
            <img src={l.images[0]} alt="" />
            <span>
              <strong>{l.title}</strong>
              <small>{l.location}</small>
            </span>
          </label>
        ))}
    </fieldset>
  );
}

function RoleEditor({
  role,
  isNew,
  onClose,
  onSave,
}: {
  role: Role;
  isNew: boolean;
  onClose: () => void;
  onSave: (r: Role) => void;
}) {
  const [r, setR] = useState(role);
  const toggle = (p: Permission) =>
    setR({
      ...r,
      permissions: r.permissions.includes(p)
        ? r.permissions.filter((x) => x !== p)
        : [...r.permissions, p],
    });
  const toggleGroup = (keys: Permission[], on: boolean) =>
    setR({
      ...r,
      permissions: on
        ? Array.from(new Set([...r.permissions, ...keys]))
        : r.permissions.filter((p) => !keys.includes(p)),
    });
  return (
    <Modal title={isNew ? "Nowa rola" : `Edytuj rolę: ${role.name}`} onClose={onClose} size="lg">
      <div className="form-grid">
        <label className="field">
          <span>Nazwa roli</span>
          <input
            value={r.name}
            onChange={(e) => setR({ ...r, name: e.target.value })}
            placeholder="np. Kierownik zmiany"
            maxLength={32}
          />
        </label>
        <div className="field">
          <span>Kolor</span>
          <div className="color-picker">
            {roleColors.map((c) => (
              <button
                key={c}
                type="button"
                className={`swatch tone-${c} ${r.color === c ? "selected" : ""}`}
                aria-label={c}
                onClick={() => setR({ ...r, color: c })}
              />
            ))}
          </div>
        </div>
        <label className="field span-2">
          <span>Opis</span>
          <input
            value={r.description}
            onChange={(e) => setR({ ...r, description: e.target.value })}
            placeholder="Za co odpowiada ta rola?"
            maxLength={90}
          />
        </label>
      </div>
      <div className="perm-matrix">
        {permissionGroups.map((g) => {
          const keys = g.items.map((i) => i.key);
          const on = keys.filter((k) => r.permissions.includes(k)).length;
          return (
            <div className="perm-group" key={g.label}>
              <div className="perm-group-head">
                <span>
                  <Icon name={g.icon} size={15} />
                  <strong>{g.label}</strong>
                  <small>
                    {on}/{keys.length}
                  </small>
                </span>
                <button
                  type="button"
                  className="text-link"
                  onClick={() => toggleGroup(keys, on < keys.length)}
                >
                  {on < keys.length ? "Zaznacz wszystkie" : "Odznacz"}
                </button>
              </div>
              {g.items.map((i) => (
                <label key={i.key} className="perm-row">
                  <input
                    type="checkbox"
                    checked={r.permissions.includes(i.key)}
                    onChange={() => toggle(i.key)}
                  />
                  <span className="perm-box" />
                  <span>
                    <strong>{i.label}</strong>
                    <small>{i.text}</small>
                  </span>
                  {i.key === "platform.admin" && <span className="pill red">Wrażliwe</span>}
                </label>
              ))}
            </div>
          );
        })}
      </div>
      <div className="modal-actions">
        <span className="muted small grow">{r.permissions.length} uprawnień wybranych</span>
        <button className="ghost-button" onClick={onClose}>
          Anuluj
        </button>
        <button className="primary-button" onClick={() => onSave(r)}>
          {isNew ? "Utwórz rolę" : "Zapisz zmiany"}
        </button>
      </div>
    </Modal>
  );
}
