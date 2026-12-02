import { useEffect, useState } from "react";

export type Route =
  | { name: "explore" }
  | { name: "listing"; id: number }
  | { name: "trips" }
  | { name: "host" }
  | { name: "add-property"; id?: number; kind?: string }
  | { name: "become-host" }
  | { name: "inbox"; id?: string }
  | { name: "reports" }
  | { name: "unpaid" }
  | { name: "settings"; section?: string }
  | { name: "team"; tab?: string }
  | { name: "staff"; id: string }
  | { name: "admin"; tab?: string };

function parse(hash: string): Route {
  const [name, param] = hash.replace(/^#\/?/, "").split("/");
  switch (name) {
    case "listing":
      return { name: "listing", id: Number(param) };
    case "trips":
      return { name: "trips" };
    case "host":
      return { name: "host" };
    case "add-property":
      return param && /^\d+$/.test(param)
        ? { name: "add-property", id: Number(param) }
        : { name: "add-property", kind: param };
    case "become-host":
      return { name: "become-host" };
    case "inbox":
      return { name: "inbox", id: param };
    case "reports":
      return { name: "reports" };
    case "unpaid":
      return { name: "unpaid" };
    case "settings":
      return { name: "settings", section: param };
    case "team":
      return { name: "team", tab: param };
    case "staff":
      return { name: "staff", id: param };
    case "admin":
      return { name: "admin", tab: param };
    default:
      return { name: "explore" };
  }
}

export function navigate(path: string) {
  window.location.hash = `/${path}`;
  window.scrollTo({ top: 0 });
}

export function useRoute() {
  const [route, setRoute] = useState<Route>(() => parse(window.location.hash));
  useEffect(() => {
    const onChange = () => setRoute(parse(window.location.hash));
    window.addEventListener("hashchange", onChange);
    return () => window.removeEventListener("hashchange", onChange);
  }, []);
  return route;
}
