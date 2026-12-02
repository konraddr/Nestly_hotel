import {
  createContext,
  ReactNode,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from "react";
import {
  AppNotification,
  Booking,
  Conversation,
  Listing,
  Settings,
  Ticket,
  isoDay,
  seedBookings,
  seedConversations,
  seedListings,
  seedNotifications,
  seedSettings,
  seedTickets,
} from "./data";
import {
  AuditEntry,
  Permission,
  Platform,
  PlatformUser,
  Role,
  StaffMember,
  seedAudit,
  seedPlatform,
  seedPlatformUsers,
  seedRoles,
  seedStaff,
  seedTitles,
} from "./team";

type State = {
  listings: Listing[];
  bookings: Booking[];
  conversations: Conversation[];
  tickets: Ticket[];
  notifications: AppNotification[];
  settings: Settings;
  saved: number[];
  search: SearchParams;
  roles: Role[];
  staff: StaffMember[];
  titles: string[];
  currentStaffId: string;
  audit: AuditEntry[];
  platform: Platform;
  platformUsers: PlatformUser[];
  /** Last chosen workspace: travelling as a guest or managing properties. */
  mode: "guest" | "host";
  /** Whether the account has a hosting profile; false simulates a brand-new traveller. */
  hostAccount: boolean;
};

export type SearchParams = {
  destination: string;
  checkIn: string;
  checkOut: string;
  guests: number;
};

type Toast = { id: number; text: string; tone: "success" | "info" | "error" };

type Store = State & {
  update: (fn: (state: State) => State) => void;
  toast: (text: string, tone?: Toast["tone"]) => void;
  toasts: Toast[];
  reset: () => void;
  listingById: (id: number) => Listing | undefined;
  sendMessage: (conversationId: string, text: string) => void;
  openConversation: (
    listing: Listing,
    bookingId?: string,
    contact?: { name: string; initials: string; role: Conversation["role"] },
  ) => string;
  notify: (n: Omit<AppNotification, "id" | "read" | "time">) => void;
  actor: StaffMember;
  actorRole: Role;
  isImpersonating: boolean;
  can: (permission: Permission) => boolean;
  canAny: (permissions: Permission[]) => boolean;
  log: (action: string, target: string, tone?: AuditEntry["tone"]) => void;
  scopedListingIds: Set<number>;
  /** True when the account has anything to manage, so the Travel/Manage switch is shown. */
  hasHosting: boolean;
  setMode: (mode: "guest" | "host") => void;
};

const KEY = "nestly-state-v1";
const initial: State = {
  listings: seedListings,
  bookings: seedBookings,
  conversations: seedConversations,
  tickets: seedTickets,
  notifications: seedNotifications,
  settings: seedSettings,
  saved: [2],
  search: { destination: "Warszawa", checkIn: isoDay(14), checkOut: isoDay(17), guests: 2 },
  roles: seedRoles,
  staff: seedStaff,
  titles: seedTitles,
  currentStaffId: "st-owner",
  audit: seedAudit,
  platform: seedPlatform,
  platformUsers: seedPlatformUsers,
  mode: "guest",
  hostAccount: true,
};

function load(): State {
  try {
    const raw = localStorage.getItem(KEY);
    if (raw) return { ...initial, ...JSON.parse(raw) };
  } catch {
    /* ignore corrupted storage */
  }
  return initial;
}

// Keep a single context instance across hot module reloads. Without this, re-evaluating this
// module during development creates a new context that the already-mounted provider doesn't supply.
const globalStore = globalThis as typeof globalThis & {
  __nestlyStoreContext?: React.Context<Store | null>;
};
const StoreContext = (globalStore.__nestlyStoreContext ??= createContext<Store | null>(null));
export const uid = (prefix = "") =>
  `${prefix}${Date.now().toString(36)}${Math.random().toString(36).slice(2, 6)}`;
export const nowTime = () =>
  new Date().toLocaleTimeString("pl-PL", { hour: "2-digit", minute: "2-digit" });

export function StoreProvider({ children }: { children: ReactNode }) {
  const [state, setState] = useState<State>(load);
  const [toasts, setToasts] = useState<Toast[]>([]);
  const stateRef = useRef(state);
  stateRef.current = state;

  useEffect(() => {
    try {
      localStorage.setItem(KEY, JSON.stringify(state));
    } catch {
      /* storage quota exceeded – keep working in memory */
    }
  }, [state]);

  const update = useCallback(
    (fn: (state: State) => State) => setState((current) => fn(current)),
    [],
  );

  const toast = useCallback((text: string, tone: Toast["tone"] = "success") => {
    const id = Date.now() + Math.random();
    setToasts((items) => [...items, { id, text, tone }]);
    setTimeout(() => setToasts((items) => items.filter((item) => item.id !== id)), 3600);
  }, []);

  const notify = useCallback((n: Omit<AppNotification, "id" | "read" | "time">) => {
    setState((s) => ({
      ...s,
      notifications: [
        { ...n, id: uid("n"), read: false, time: "Przed chwilą" },
        ...s.notifications,
      ],
    }));
    if (
      stateRef.current.settings.notify.push &&
      "Notification" in window &&
      Notification.permission === "granted"
    ) {
      try {
        new Notification(n.title, { body: n.text });
      } catch {
        /* unsupported context */
      }
    }
  }, []);

  const sendMessage = useCallback((conversationId: string, text: string) => {
    setState((s) => ({
      ...s,
      conversations: s.conversations.map((c) =>
        c.id === conversationId
          ? { ...c, messages: [...c.messages, { id: uid("m"), from: "me", text, time: nowTime() }] }
          : c,
      ),
    }));
    const conversation = stateRef.current.conversations.find((c) => c.id === conversationId);
    if (!conversation) return;
    const reply =
      conversation.role === "Wsparcie"
        ? "Dziękujemy za wiadomość. Konsultant odpowie w ciągu kilku minut."
        : conversation.role === "Gość"
          ? "Dziękuję za szybką odpowiedź!"
          : "Dziękujemy, przekazaliśmy informację recepcji. Do zobaczenia!";
    setTimeout(() => {
      setState((s) => ({
        ...s,
        conversations: s.conversations.map((c) =>
          c.id === conversationId
            ? {
                ...c,
                unread: c.unread + 1,
                messages: [
                  ...c.messages,
                  { id: uid("m"), from: "them", text: reply, time: nowTime() },
                ],
              }
            : c,
        ),
      }));
    }, 2200);
  }, []);

  const openConversation = useCallback(
    (
      listing: Listing,
      bookingId?: string,
      contact?: { name: string; initials: string; role: Conversation["role"] },
    ) => {
      const who = contact ?? {
        name: listing.host,
        initials: listing.hostInitials,
        role: "Gospodarz" as const,
      };
      const existing = stateRef.current.conversations.find(
        (c) => c.name === who.name && c.role === who.role,
      );
      if (existing) return existing.id;
      const id = uid("c");
      const conversation: Conversation = {
        id,
        name: who.name,
        initials: who.initials,
        role: who.role,
        listingId: listing.id,
        bookingId,
        unread: 0,
        messages: [],
      };
      stateRef.current = {
        ...stateRef.current,
        conversations: [conversation, ...stateRef.current.conversations],
      };
      setState((s) => ({ ...s, conversations: [conversation, ...s.conversations] }));
      return id;
    },
    [],
  );

  const log = useCallback((action: string, target: string, tone: AuditEntry["tone"] = "blue") => {
    setState((s) => {
      const actor = s.staff.find((m) => m.id === s.currentStaffId) ?? s.staff[0];
      return {
        ...s,
        audit: [
          { id: uid("a"), actor: actor.name, action, target, time: `Dziś, ${nowTime()}`, tone },
          ...s.audit,
        ].slice(0, 200),
      };
    });
  }, []);

  const actor =
    state.staff.find((m) => m.id === state.currentStaffId) ??
    state.staff.find((m) => m.owner) ??
    state.staff[0];
  const actorRole = state.roles.find((r) => r.id === actor?.roleId) ?? state.roles[0];
  const owned = state.listings.filter((l) => l.ownedByMe).map((l) => l.id);
  const scopedListingIds = new Set(
    actor?.properties.length ? owned.filter((id) => actor.properties.includes(id)) : owned,
  );
  // A traveller without a hosting profile has no staff permissions at all.
  const permitted = (p: Permission) =>
    state.hostAccount && actor?.status === "active" && actorRole.permissions.includes(p);
  const hasHosting =
    state.hostAccount &&
    (owned.length > 0 || !actor?.owner || actorRole.permissions.includes("platform.admin"));

  const value = useMemo<Store>(
    () => ({
      ...state,
      actor,
      actorRole,
      isImpersonating: !actor?.owner,
      can: permitted,
      canAny: (ps: Permission[]) => ps.some(permitted),
      hasHosting,
      setMode: (mode: "guest" | "host") => setState((s) => (s.mode === mode ? s : { ...s, mode })),
      log,
      scopedListingIds,
      update,
      toast,
      toasts,
      notify,
      sendMessage,
      openConversation,
      listingById: (id: number) => state.listings.find((l) => l.id === id),
      reset: () => {
        localStorage.removeItem(KEY);
        setState(initial);
      },
    }),
    [state, toasts, update, toast, notify, sendMessage, openConversation, log],
  );

  return <StoreContext.Provider value={value}>{children}</StoreContext.Provider>;
}

export function useStore() {
  const store = useContext(StoreContext);
  if (!store) throw new Error("useStore must be used inside StoreProvider");
  return store;
}
