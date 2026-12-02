import { useState } from "react";
import {
  amenityIcons,
  guestsLabel,
  Listing,
  nightsBetween,
  nightsLabel,
  formatDate,
  Vibe,
  vibes,
} from "../data";
import { Icon } from "../icons";
import { navigate } from "../router";
import { useStore } from "../store";

const categories = [
  "Wszystkie",
  "Apartamenty",
  "Hotele",
  "Z basenem",
  "Bezpłatny parking",
  "Natychmiastowa rezerwacja",
];
const sorts = ["Polecane", "Cena: rosnąco", "Cena: malejąco", "Najwyżej oceniane"] as const;

export function ListingCard({
  listing,
  active,
  saved,
  onHover,
  onSave,
}: {
  listing: Listing;
  active: boolean;
  saved: boolean;
  onHover: (id: number | null) => void;
  onSave: () => void;
}) {
  const [slide, setSlide] = useState(0);
  const move = (direction: number) =>
    setSlide((current) => (current + direction + listing.images.length) % listing.images.length);
  const open = () => navigate(`listing/${listing.id}`);

  return (
    <article
      className={`listing-card ${active ? "active" : ""}`}
      onMouseEnter={() => onHover(listing.id)}
      onMouseLeave={() => onHover(null)}
    >
      <div className="carousel">
        <div
          className="carousel-track"
          style={{ transform: `translateX(-${slide * 100}%)` }}
          onClick={open}
        >
          {listing.images.map((src, index) => (
            <img
              key={src + index}
              src={src}
              alt={`${listing.title}, zdjęcie ${index + 1}`}
              loading="lazy"
            />
          ))}
        </div>
        <span className={`badge ${listing.badge === "Zweryfikowany Hotel" ? "verified" : ""}`}>
          <Icon
            name={
              listing.badge === "Zweryfikowany Hotel"
                ? "shield"
                : listing.badge === "Nowość"
                  ? "sparkles"
                  : "crown"
            }
            size={13}
          />
          {listing.badge}
        </span>
        <button
          className={`save-button ${saved ? "saved" : ""}`}
          onClick={onSave}
          aria-label={saved ? "Usuń z ulubionych" : "Dodaj do ulubionych"}
        >
          <Icon name="heart" size={17} />
        </button>
        {listing.images.length > 1 && (
          <>
            <button
              className="carousel-arrow prev"
              onClick={() => move(-1)}
              aria-label="Poprzednie zdjęcie"
            >
              <Icon name="left" size={16} />
            </button>
            <button
              className="carousel-arrow next"
              onClick={() => move(1)}
              aria-label="Następne zdjęcie"
            >
              <Icon name="right" size={16} />
            </button>
            <div className="dots">
              {listing.images.map((_, index) => (
                <button
                  key={index}
                  className={slide === index ? "current" : ""}
                  onClick={() => setSlide(index)}
                  aria-label={`Pokaż zdjęcie ${index + 1}`}
                />
              ))}
            </div>
          </>
        )}
      </div>
      <button className="listing-body" onClick={open}>
        <div className="listing-title-row">
          <h3>{listing.title}</h3>
          <span className="rating">
            <Icon name="star" size={13} />{" "}
            {listing.reviews ? listing.rating.toFixed(2).replace(".", ",") : "Nowy"}{" "}
            {listing.reviews > 0 && <em>({listing.reviews} opinii)</em>}
          </span>
        </div>
        <p className="location">
          <Icon name="pin" size={14} />
          {listing.location}
        </p>
        <p className="listing-type">{listing.type}</p>
        <ul className="amenities">
          {listing.amenities.slice(0, 3).map((amenity) => (
            <li key={amenity} title={amenity}>
              <Icon name={amenityIcons[amenity]} size={15} />
              {amenity}
            </li>
          ))}
        </ul>
        <div className="listing-footer">
          {listing.scarcity ? (
            <p className="scarcity">Ostatnia szansa! Został 1 pokój</p>
          ) : (
            <p className="free-cancel">
              {listing.cancellation === "Restrykcyjne" ? "Najlepsza cena" : "Bezpłatne odwołanie"}
            </p>
          )}
          <p className="price">
            {listing.oldPrice && <s>{listing.oldPrice} zł</s>}
            <strong>{listing.price} zł</strong>
            <span>/ noc</span>
          </p>
        </div>
      </button>
    </article>
  );
}

export function Explore() {
  const { listings, saved, search, update, toast, platform } = useStore();
  const [draft, setDraft] = useState(search);
  const [vibeOpen, setVibeOpen] = useState(false);
  const [activeVibe, setActiveVibe] = useState<Vibe | null>(null);
  const [category, setCategory] = useState("Wszystkie");
  const [sort, setSort] = useState<(typeof sorts)[number]>("Polecane");
  const [sortOpen, setSortOpen] = useState(false);
  const [filtersOpen, setFiltersOpen] = useState(false);
  const [maxPrice, setMaxPrice] = useState(800);
  const [onlySaved, setOnlySaved] = useState(false);
  const [hovered, setHovered] = useState<number | null>(null);
  const [guestOpen, setGuestOpen] = useState(false);
  const [mobileView, setMobileView] = useState<"list" | "map">("list");
  const [zoom, setZoom] = useState(1);
  const nights = nightsBetween(search.checkIn, search.checkOut);

  const query = search.destination.trim().toLowerCase();
  let visible = listings.filter((listing) => {
    if (listing.status !== "active") return false;
    if (
      query &&
      !`${listing.location} ${listing.city} ${listing.title}`
        .toLowerCase()
        .includes(query.split(",")[0])
    )
      return false;
    if (listing.maxGuests < search.guests) return false;
    if (listing.price > maxPrice) return false;
    if (onlySaved && !saved.includes(listing.id)) return false;
    if (activeVibe && !listing.vibes.includes(activeVibe)) return false;
    if (category === "Apartamenty") return listing.kind !== "Hotel";
    if (category === "Hotele") return listing.kind === "Hotel";
    if (category === "Z basenem") return listing.amenities.includes("Basen");
    if (category === "Bezpłatny parking") return listing.amenities.includes("Parking");
    if (category === "Natychmiastowa rezerwacja") return listing.instant;
    return true;
  });
  if (sort === "Cena: rosnąco") visible = [...visible].sort((a, b) => a.price - b.price);
  if (sort === "Cena: malejąco") visible = [...visible].sort((a, b) => b.price - a.price);
  if (sort === "Najwyżej oceniane") visible = [...visible].sort((a, b) => b.rating - a.rating);

  const highlightedId = hovered ?? (visible.some((item) => item.id === 1) ? 1 : visible[0]?.id);
  const highlighted = visible.find((item) => item.id === highlightedId);
  const toggleSaved = (id: number) =>
    update((s) => ({
      ...s,
      saved: s.saved.includes(id) ? s.saved.filter((x) => x !== id) : [...s.saved, id],
    }));
  const activeFilters = (maxPrice < 800 ? 1 : 0) + (onlySaved ? 1 : 0);

  function submit(event: React.FormEvent) {
    event.preventDefault();
    if (draft.checkOut <= draft.checkIn)
      return toast("Data wymeldowania musi być późniejsza niż zameldowania", "error");
    update((s) => ({ ...s, search: draft }));
    setGuestOpen(false);
  }

  function clearAll() {
    setActiveVibe(null);
    setCategory("Wszystkie");
    setMaxPrice(800);
    setOnlySaved(false);
    setDraft((d) => ({ ...d, destination: "" }));
    update((s) => ({ ...s, search: { ...s.search, destination: "" } }));
  }

  return (
    <>
      <section className="search-zone">
        <form className="search-pill" onSubmit={submit}>
          <label className="search-segment">
            <span>Gdzie jedziesz?</span>
            <input
              value={draft.destination}
              onChange={(event) => setDraft({ ...draft, destination: event.target.value })}
              placeholder="Szukaj miejsc"
            />
          </label>
          <div className="search-segment">
            <span>Zameldowanie - Wymeldowanie</span>
            <div className="date-pair">
              <input
                type="date"
                aria-label="Zameldowanie"
                value={draft.checkIn}
                onChange={(e) =>
                  setDraft({
                    ...draft,
                    checkIn: e.target.value,
                    checkOut: e.target.value >= draft.checkOut ? e.target.value : draft.checkOut,
                  })
                }
              />
              <span>–</span>
              <input
                type="date"
                aria-label="Wymeldowanie"
                value={draft.checkOut}
                min={draft.checkIn}
                onChange={(e) => setDraft({ ...draft, checkOut: e.target.value })}
              />
            </div>
          </div>
          <div className="search-segment guests">
            <button type="button" onClick={() => setGuestOpen((open) => !open)}>
              <span>Liczba gości</span>
              <strong>{guestsLabel(draft.guests)}</strong>
            </button>
            {guestOpen && (
              <div className="guest-popover">
                <span>Goście</span>
                <div>
                  <button
                    type="button"
                    onClick={() => setDraft({ ...draft, guests: Math.max(1, draft.guests - 1) })}
                    aria-label="Mniej gości"
                  >
                    <Icon name="minus" size={14} />
                  </button>
                  <strong>{draft.guests}</strong>
                  <button
                    type="button"
                    onClick={() => setDraft({ ...draft, guests: Math.min(12, draft.guests + 1) })}
                    aria-label="Więcej gości"
                  >
                    <Icon name="plus" size={14} />
                  </button>
                </div>
              </div>
            )}
          </div>
          <button className="search-submit" aria-label="Szukaj">
            <Icon name="search" size={19} />
            <span>Szukaj</span>
          </button>
        </form>
        {platform.aiVibe && <button
          className={`filter-button ${vibeOpen || activeVibe ? "active" : ""}`}
          onClick={() => {
            setVibeOpen((open) => !open);
            setFiltersOpen(false);
          }}
        >
          <Icon name="sparkles" size={17} />
          Szukaj po klimacie <b>AI Vibe</b>
        </button>}
        <button
          className={`filter-button plain ${filtersOpen ? "active" : ""}`}
          onClick={() => {
            setFiltersOpen((o) => !o);
            setVibeOpen(false);
          }}
        >
          <Icon name="sliders" size={17} />
          Filtry{activeFilters > 0 && <b className="count">{activeFilters}</b>}
        </button>

        {vibeOpen && (
          <div className="vibe-panel">
            <div>
              <Icon name="sparkles" size={16} />
              <strong>Jaki klimat wyjazdu Cię interesuje?</strong>
              <span>AI dopasuje obiekty na podstawie opinii i zdjęć</span>
            </div>
            <div className="vibe-chips">
              {vibes.map((vibe) => (
                <button
                  key={vibe}
                  className={activeVibe === vibe ? "selected" : ""}
                  onClick={() => setActiveVibe(activeVibe === vibe ? null : vibe)}
                >
                  {vibe}
                </button>
              ))}
            </div>
            <button className="close-vibe" onClick={() => setVibeOpen(false)} aria-label="Zamknij">
              <Icon name="close" size={16} />
            </button>
          </div>
        )}
        {filtersOpen && (
          <div className="vibe-panel filters-panel">
            <label className="range-field">
              <span>
                Maks. cena za noc{" "}
                <strong>{maxPrice >= 800 ? "bez limitu" : `${maxPrice} zł`}</strong>
              </span>
              <input
                type="range"
                min="200"
                max="800"
                step="10"
                value={maxPrice}
                onChange={(e) => setMaxPrice(Number(e.target.value))}
              />
            </label>
            <label className="check-field">
              <input
                type="checkbox"
                checked={onlySaved}
                onChange={(e) => setOnlySaved(e.target.checked)}
              />
              <span />
              Tylko ulubione ({saved.length})
            </label>
            <button
              className="text-link"
              onClick={() => {
                setMaxPrice(800);
                setOnlySaved(false);
              }}
            >
              Wyczyść
            </button>
            <button
              className="close-vibe"
              onClick={() => setFiltersOpen(false)}
              aria-label="Zamknij"
            >
              <Icon name="close" size={16} />
            </button>
          </div>
        )}
      </section>

      <main className={`split view-${mobileView}`}>
        <section className="results">
          <div className="results-head">
            <div>
              <p>
                {visible.length} obiektów · {search.destination || "Wszędzie"} ·{" "}
                {formatDate(search.checkIn)} – {formatDate(search.checkOut)} · {nightsLabel(nights)}
              </p>
              <h1>
                {activeVibe ? (
                  <>
                    Klimat: <span>{activeVibe}</span>
                  </>
                ) : (
                  `Noclegi ${search.destination ? `– ${search.destination}` : "w całej Polsce"}`
                )}
              </h1>
            </div>
            <div className="sort-anchor">
              <button className="sort" onClick={() => setSortOpen((o) => !o)}>
                Sortuj: <strong>{sort}</strong>
                <Icon name="chevron" size={14} />
              </button>
              {sortOpen && (
                <div className="sort-menu">
                  {sorts.map((s) => (
                    <button
                      key={s}
                      className={s === sort ? "current" : ""}
                      onClick={() => {
                        setSort(s);
                        setSortOpen(false);
                      }}
                    >
                      {s}
                      {s === sort && <Icon name="check" size={14} />}
                    </button>
                  ))}
                </div>
              )}
            </div>
          </div>
          <div className="categories">
            {categories.map((item) => (
              <button
                key={item}
                className={category === item ? "active" : ""}
                onClick={() => setCategory(item)}
              >
                {item}
              </button>
            ))}
          </div>
          <div className="trust-note">
            <Icon name="shield" size={16} />
            <span>
              <strong>Gwarancja Nestly:</strong> każdy obiekt jest weryfikowany, a płatność trafia
              do gospodarza dopiero po zameldowaniu.
            </span>
          </div>

          <div className="listing-grid">
            {visible.map((listing) => (
              <ListingCard
                key={listing.id}
                listing={listing}
                active={highlightedId === listing.id}
                saved={saved.includes(listing.id)}
                onHover={setHovered}
                onSave={() => toggleSaved(listing.id)}
              />
            ))}
          </div>
          {!visible.length && (
            <div className="empty">
              <Icon name="search" size={22} />
              <strong>Brak obiektów pasujących do wyszukiwania</strong>
              <span>Zmień kryteria lub wyczyść filtry.</span>
              <button onClick={clearAll}>Wyczyść filtry</button>
            </div>
          )}
        </section>

        <aside className="map-panel" aria-label="Mapa obiektów">
          <div className="map" style={{ "--zoom": zoom } as React.CSSProperties}>
            <div className="map-canvas">
              <svg
                className="map-base"
                viewBox="0 0 800 900"
                preserveAspectRatio="xMidYMid slice"
                aria-hidden="true"
              >
                <defs>
                  <radialGradient id="heatHigh">
                    <stop offset="0" stopColor="#FF5A5F" stopOpacity=".26" />
                    <stop offset="1" stopColor="#FF5A5F" stopOpacity="0" />
                  </radialGradient>
                  <radialGradient id="heatMid">
                    <stop offset="0" stopColor="#F59E0B" stopOpacity=".2" />
                    <stop offset="1" stopColor="#F59E0B" stopOpacity="0" />
                  </radialGradient>
                  <radialGradient id="heatLow">
                    <stop offset="0" stopColor="#10B981" stopOpacity=".2" />
                    <stop offset="1" stopColor="#10B981" stopOpacity="0" />
                  </radialGradient>
                </defs>
                <rect width="800" height="900" fill="#F5F6F3" />
                <path
                  d="M80 120h150l40 90-30 110H60zM300 600l110-30 70 90-40 120-150-20zM600 520l120 20 30 130-110 40-70-90z"
                  fill="#E7F0E4"
                />
                <path
                  d="M690 -20C640 120 690 220 620 320S520 470 560 590 690 760 650 940h140V-20Z"
                  fill="#DCEBF5"
                />
                <path
                  d="M690 -20C640 120 690 220 620 320S520 470 560 590 690 760 650 940"
                  fill="none"
                  stroke="#C8DDEB"
                  strokeWidth="3"
                />
                <g stroke="#fff" strokeLinecap="round" fill="none">
                  <path d="M0 360C160 340 340 390 520 350S720 300 800 320" strokeWidth="16" />
                  <path d="M380 0C390 180 360 340 400 520S460 760 430 900" strokeWidth="16" />
                  <path d="M0 640C180 610 320 660 500 620S700 560 800 600" strokeWidth="11" />
                  <path
                    d="M140 0C170 220 150 430 200 900M560 0C520 140 560 230 520 350"
                    strokeWidth="9"
                  />
                  <path
                    d="M0 200 800 160M0 500C200 520 400 470 600 480M240 900C270 760 300 700 380 650M620 900C590 780 560 720 500 640"
                    strokeWidth="6"
                  />
                </g>
                <g stroke="#E6E7E3" fill="none" strokeWidth="2">
                  <path d="M0 80h800M0 270h800M0 430h800M0 560h800M0 760h800M60 0v900M260 0v900M470 0v900M300 0l-80 900M610 0v300" />
                </g>
                <circle cx="440" cy="400" r="170" fill="url(#heatHigh)" />
                <circle cx="420" cy="210" r="120" fill="url(#heatHigh)" />
                <circle cx="560" cy="290" r="140" fill="url(#heatMid)" />
                <circle cx="380" cy="700" r="160" fill="url(#heatLow)" />
                <circle cx="150" cy="430" r="140" fill="url(#heatLow)" />
                <circle cx="580" cy="760" r="120" fill="url(#heatMid)" />
                <g
                  fill="#9CA3AF"
                  fontFamily="Plus Jakarta Sans, sans-serif"
                  fontSize="13"
                  fontWeight="600"
                  letterSpacing="1.5"
                >
                  <text x="340" y="250">
                    STARE MIASTO
                  </text>
                  <text x="330" y="455">
                    ŚRÓDMIEŚCIE
                  </text>
                  <text x="660" y="260">
                    PRAGA
                  </text>
                  <text x="320" y="740">
                    MOKOTÓW
                  </text>
                  <text x="560" y="840">
                    WILANÓW
                  </text>
                  <text x="90" y="300">
                    WOLA
                  </text>
                  <text x="480" y="345">
                    POWIŚLE
                  </text>
                </g>
                <text
                  x="700"
                  y="520"
                  fill="#8DB3CC"
                  fontFamily="Plus Jakarta Sans, sans-serif"
                  fontSize="14"
                  fontStyle="italic"
                  transform="rotate(-70 700 520)"
                >
                  Wisła
                </text>
              </svg>

              {visible.map((listing) => (
                <button
                  key={listing.id}
                  className={`price-pin ${highlightedId === listing.id ? "active" : ""} ${saved.includes(listing.id) ? "saved" : ""}`}
                  style={{ left: `${listing.x}%`, top: `${listing.y}%` }}
                  onMouseEnter={() => setHovered(listing.id)}
                  onMouseLeave={() => setHovered(null)}
                  onFocus={() => setHovered(listing.id)}
                  onClick={() => navigate(`listing/${listing.id}`)}
                >
                  {saved.includes(listing.id) && <Icon name="heart" size={11} />}
                  {listing.price} zł
                </button>
              ))}

              {highlighted && (
                <div
                  className={`map-preview ${highlighted.y < 40 ? "below" : ""}`}
                  style={{ left: `${highlighted.x}%`, top: `${highlighted.y}%` }}
                >
                  <img src={highlighted.images[0]} alt="" />
                  <div>
                    <span className="rating">
                      <Icon name="star" size={12} />{" "}
                      {highlighted.rating.toFixed(2).replace(".", ",")}{" "}
                      <em>({highlighted.reviews})</em>
                    </span>
                    <strong>{highlighted.title}</strong>
                    <small>{highlighted.location}</small>
                    <p>
                      <b>{highlighted.price} zł</b> / noc
                      {highlighted.scarcity && <em>Został 1 pokój</em>}
                    </p>
                  </div>
                </div>
              )}
            </div>

            <div className="map-top">
              <label className="map-check">
                <input type="checkbox" defaultChecked />
                <span />
                Szukaj podczas przesuwania mapy
              </label>
            </div>
            <div className="heat-legend">
              <strong>Mapa cen dzielnic</strong>
              <div className="legend-bar" />
              <div className="legend-labels">
                <span>Taniej</span>
                <span>Średnio</span>
                <span>Drożej</span>
              </div>
            </div>
            <div className="map-controls">
              <button
                onClick={() => setZoom((value) => Math.min(1.35, value + 0.1))}
                aria-label="Przybliż"
              >
                <Icon name="plus" size={17} />
              </button>
              <button
                onClick={() => setZoom((value) => Math.max(0.9, value - 0.1))}
                aria-label="Oddal"
              >
                <Icon name="minus" size={17} />
              </button>
              <button onClick={() => setZoom(1)} aria-label="Wyśrodkuj">
                <Icon name="locate" size={17} />
              </button>
            </div>
          </div>
        </aside>
      </main>

      <button
        className="mobile-switch"
        onClick={() => setMobileView(mobileView === "list" ? "map" : "list")}
      >
        <Icon name={mobileView === "list" ? "map" : "list"} size={17} />
        {mobileView === "list" ? "Pokaż mapę" : "Pokaż listę"}
      </button>
    </>
  );
}
