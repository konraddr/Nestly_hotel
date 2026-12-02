import { useEffect, useState } from "react";
import { Header } from "./components/Header";
import { hostOnlyRoutes, modeFor, NoAccess, RoleBadge } from "./components/ui";
import { Icon } from "./icons";
import { navigate, useRoute } from "./router";
import { StoreProvider, useStore } from "./store";
import { permissionLabel, roleRoute } from "./team";
import { Admin } from "./views/Admin";
import { BecomeHost } from "./views/BecomeHost";
import { AddProperty } from "./views/AddProperty";
import { Explore } from "./views/Explore";
import { HostDashboard } from "./views/HostDashboard";
import { Inbox } from "./views/Inbox";
import { ListingDetail } from "./views/ListingDetail";
import { Reports } from "./views/Reports";
import { Settings } from "./views/Settings";
import { StaffProfile } from "./views/StaffProfile";
import { Team } from "./views/Team";
import { Trips } from "./views/Trips";
import { Unpaid } from "./views/Unpaid";

function Toasts() {
  const { toasts } = useStore();
  return (
    <div className="toasts" aria-live="polite">
      {toasts.map((t) => (
        <div key={t.id} className={`toast ${t.tone}`}>
          <Icon
            name={t.tone === "error" ? "alert" : t.tone === "info" ? "info" : "check"}
            size={16}
          />
          {t.text}
        </div>
      ))}
    </div>
  );
}

function Banners() {
  const { platform, isImpersonating, actor, actorRole, staff, update } = useStore();
  const [hidden, setHidden] = useState("");
  return (
    <>
      {platform.maintenance && hidden !== platform.maintenanceText && (
        <div className="top-banner maintenance" role="status">
          <Icon name="alert" size={15} />
          <span>{platform.maintenanceText}</span>
          <button
            className="icon-only"
            aria-label="Ukryj komunikat"
            onClick={() => setHidden(platform.maintenanceText)}
          >
            <Icon name="close" size={14} />
          </button>
        </div>
      )}
      {isImpersonating && (
        <div className="top-banner impersonation" role="status">
          <Icon name="eye" size={15} />
          <span>
            Podgląd jako <strong>{actor.name}</strong>
          </span>
          <RoleBadge role={actorRole} />
          <button
            className="banner-action"
            onClick={() => {
              const owner = staff.find((m) => m.owner);
              if (owner) update((s) => ({ ...s, currentStaffId: owner.id }));
              navigate("admin/staff");
            }}
          >
            Wróć do konta właściciela
          </button>
        </div>
      )}
    </>
  );
}

function Screen() {
  const route = useRoute();
  const { canAny, mode, hasHosting, hostAccount, setMode } = useStore();
  const effectiveMode = modeFor(route, mode, hasHosting);
  // Remember the workspace implied by the current screen so shared screens (inbox, settings) follow it.
  useEffect(() => {
    if (effectiveMode !== mode) setMode(effectiveMode);
  }, [effectiveMode, mode, setMode]);
  const required = roleRoute[route.name];
  let view;
  switch (route.name) {
    case "listing":
      view = <ListingDetail key={route.id} id={route.id} />;
      break;
    case "trips":
      view = <Trips route={route} />;
      break;
    case "host":
      view = <HostDashboard route={route} />;
      break;
    case "add-property":
      view = (
        <AddProperty key={route.id ?? `new-${route.kind ?? ""}`} id={route.id} kind={route.kind} />
      );
      break;
    case "inbox":
      view = <Inbox route={route} id={route.id} />;
      break;
    case "reports":
      view = <Reports route={route} />;
      break;
    case "unpaid":
      view = <Unpaid route={route} />;
      break;
    case "settings":
      view = <Settings route={route} section={route.section} />;
      break;
    case "become-host":
      view = <BecomeHost />;
      break;
    case "team":
      view = <Team route={route} tab={route.tab} />;
      break;
    case "staff":
      view = <StaffProfile key={route.id} route={route} id={route.id} />;
      break;
    case "admin":
      view = <Admin route={route} tab={route.tab} />;
      break;
    default:
      view = <Explore />;
  }
  const onboarding = !hostAccount && route.name === "add-property" && !route.id;
  if (!hasHosting && hostOnlyRoutes.includes(route.name) && !onboarding) {
    // Nothing to manage yet: management screens lead to the "become a host" landing.
    view = <BecomeHost />;
  } else if (required && !onboarding && !canAny(required)) {
    view = (
      <NoAccess route={route} permission={required.map((p) => permissionLabel[p]).join(" lub ")} />
    );
  }
  return (
    <div className={`app route-${route.name} mode-${effectiveMode}`}>
      <Banners />
      <Header route={route} />
      {view}
      <Toasts />
    </div>
  );
}

export default function App() {
  return (
    <StoreProvider>
      <Screen />
    </StoreProvider>
  );
}
