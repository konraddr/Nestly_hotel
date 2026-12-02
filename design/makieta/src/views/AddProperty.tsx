import { useState } from "react";
import { allAmenities, Amenity, amenityIcons, Listing, samplePhotos, Vibe, vibes } from "../data";
import { Icon, IconName } from "../icons";
import { navigate } from "../router";
import { useStore } from "../store";
import { ListingCard } from "./Explore";
import { Switch } from "../components/ui";

const kinds: { kind: Listing["kind"]; icon: IconName; text: string }[] = [
  { kind: "Apartament", icon: "building", text: "Mieszkanie lub loft w budynku" },
  { kind: "Dom", icon: "home", text: "Dom, domek lub willa" },
  { kind: "Hotel", icon: "door", text: "Hotel, pensjonat, aparthotel" },
  { kind: "Pokój", icon: "bed", text: "Pokój w Twoim lokalu" },
];
const steps = [
  "Typ obiektu",
  "Lokalizacja i układ",
  "Udogodnienia",
  "Zdjęcia",
  "Opis i cena",
  "Podsumowanie",
];

type Draft = {
  kind: Listing["kind"];
  scope: "Cały obiekt" | "Pokój prywatny";
  title: string;
  city: string;
  district: string;
  maxGuests: number;
  bedrooms: number;
  bathrooms: number;
  amenities: Amenity[];
  vibes: Vibe[];
  images: string[];
  description: string;
  price: number;
  instant: boolean;
  cancellation: Listing["cancellation"];
};

const kindSlugs: Record<string, Listing["kind"]> = {
  hotel: "Hotel",
  dom: "Dom",
  apartament: "Apartament",
  pokoj: "Pokój",
};

function fromListing(l?: Listing, kind: Listing["kind"] = "Apartament"): Draft {
  if (!l)
    return {
      kind,
      scope: "Cały obiekt",
      title: "",
      city: "Warszawa",
      district: "",
      maxGuests: 2,
      bedrooms: 1,
      bathrooms: 1,
      amenities: ["Wi-Fi"],
      vibes: [],
      images: [],
      description: "",
      price: 300,
      instant: true,
      cancellation: "Elastyczne",
    };
  const [district, city] = l.location.split(",").map((p) => p.trim());
  return {
    kind: l.kind,
    scope: l.type.startsWith("Pokój") ? "Pokój prywatny" : "Cały obiekt",
    title: l.title,
    city: city ?? l.city,
    district: district ?? "",
    maxGuests: l.maxGuests,
    bedrooms: l.bedrooms,
    bathrooms: l.bathrooms,
    amenities: l.amenities,
    vibes: l.vibes,
    images: l.images,
    description: l.description,
    price: l.price,
    instant: l.instant,
    cancellation: l.cancellation,
  };
}

// Downscale uploads so they can be stored locally without exceeding storage quotas.
function shrink(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const img = new Image();
    const url = URL.createObjectURL(file);
    img.onload = () => {
      const scale = Math.min(1, 1100 / Math.max(img.width, img.height));
      const canvas = document.createElement("canvas");
      canvas.width = Math.round(img.width * scale);
      canvas.height = Math.round(img.height * scale);
      canvas.getContext("2d")?.drawImage(img, 0, 0, canvas.width, canvas.height);
      URL.revokeObjectURL(url);
      resolve(canvas.toDataURL("image/jpeg", 0.78));
    };
    img.onerror = reject;
    img.src = url;
  });
}

function Counter({
  label,
  value,
  min = 0,
  max = 20,
  onChange,
}: {
  label: string;
  value: number;
  min?: number;
  max?: number;
  onChange: (v: number) => void;
}) {
  return (
    <div className="counter-row">
      <span>{label}</span>
      <div>
        <button
          type="button"
          disabled={value <= min}
          onClick={() => onChange(value - 1)}
          aria-label={`Mniej: ${label}`}
        >
          <Icon name="minus" size={14} />
        </button>
        <strong>{value}</strong>
        <button
          type="button"
          disabled={value >= max}
          onClick={() => onChange(value + 1)}
          aria-label={`Więcej: ${label}`}
        >
          <Icon name="plus" size={14} />
        </button>
      </div>
    </div>
  );
}

export function AddProperty({ id, kind }: { id?: number; kind?: string }) {
  const { listingById, update, toast, notify, settings, platform, log, hostAccount } = useStore();
  const existing = id ? listingById(id) : undefined;
  const [d, setD] = useState<Draft>(() => fromListing(existing, kindSlugs[kind ?? ""]));
  const [step, setStep] = useState(0);
  const [touched, setTouched] = useState(false);
  const set = (patch: Partial<Draft>) => setD((current) => ({ ...current, ...patch }));

  const suggested =
    Math.round(
      ({ Apartament: 330, Dom: 480, Hotel: 420, Pokój: 210 }[d.kind] +
        d.bedrooms * 40 +
        (d.amenities.includes("Basen") ? 80 : 0) +
        (d.city.toLowerCase().includes("warszawa") ? 40 : 0)) /
        10,
    ) * 10;

  const errors: string[][] = [
    [],
    [
      !d.title.trim() && "Podaj nazwę obiektu",
      d.title.trim().length > 0 && d.title.trim().length < 8 && "Nazwa powinna mieć min. 8 znaków",
      !d.city.trim() && "Podaj miasto",
      !d.district.trim() && "Podaj dzielnicę lub okolicę",
    ].filter(Boolean) as string[],
    [d.amenities.length === 0 && "Wybierz co najmniej jedno udogodnienie"].filter(
      Boolean,
    ) as string[],
    [d.images.length < 3 && `Dodaj co najmniej 3 zdjęcia (masz ${d.images.length})`].filter(
      Boolean,
    ) as string[],
    [
      d.description.trim().length < 50 &&
        `Opis musi mieć min. 50 znaków (${d.description.trim().length}/50)`,
      d.price < platform.minPrice && `Cena musi wynosić co najmniej ${platform.minPrice} zł`,
    ].filter(Boolean) as string[],
    [],
  ];
  const stepValid = (i: number) => errors[i].length === 0;
  const allValid = errors.every((e) => e.length === 0);

  function next() {
    setTouched(true);
    if (!stepValid(step)) return;
    setTouched(false);
    setStep((s) => Math.min(steps.length - 1, s + 1));
  }

  function build(status: Listing["status"]): Listing {
    const typeText = `${d.scope === "Pokój prywatny" ? "Pokój prywatny" : d.kind === "Hotel" ? "Hotel" : `Cały ${d.kind === "Dom" ? "dom" : "apartament"}`} · ${d.bedrooms} ${d.bedrooms === 1 ? "sypialnia" : "sypialnie"}`;
    const initials = settings.name
      .split(" ")
      .map((p) => p[0])
      .join("")
      .slice(0, 2);
    return {
      ...(existing ?? {
        id: Date.now(),
        rating: 0,
        reviews: 0,
        occupancy: 0,
        views: 0,
        x: 35 + Math.random() * 35,
        y: 30 + Math.random() * 50,
        badge: "Nowość" as const,
      }),
      title: d.title.trim(),
      city: d.city.trim(),
      location: `${d.district.trim()}, ${d.city.trim()}`,
      type: typeText,
      kind: d.kind,
      images: d.images,
      amenities: d.amenities,
      vibes: d.vibes,
      description: d.description.trim(),
      price: d.price,
      instant: d.instant,
      cancellation: d.cancellation,
      maxGuests: d.maxGuests,
      bedrooms: d.bedrooms,
      bathrooms: d.bathrooms,
      host: settings.name,
      hostInitials: initials,
      ownedByMe: true,
      status,
    };
  }

  function save(status: Listing["status"]) {
    if (status !== "draft" && !allValid) {
      setStep(errors.findIndex((e) => e.length > 0));
      setTouched(true);
      return toast("Uzupełnij brakujące informacje przed publikacją", "error");
    }
    if (status === "draft" && !d.title.trim()) {
      setStep(1);
      setTouched(true);
      return toast("Podaj przynajmniej nazwę, aby zapisać szkic", "error");
    }
    // New listings go through Super Admin moderation when the platform requires it.
    const needsReview =
      status === "active" &&
      platform.reviewNewListings &&
      (!existing || existing.status === "draft" || existing.status === "review");
    const listing = build(needsReview ? "review" : status);
    log(
      existing
        ? "zaktualizował(a) ofertę"
        : needsReview
          ? "wysłał(a) ofertę do weryfikacji"
          : "opublikował(a) ofertę",
      listing.title,
      "blue",
    );
    update((s) => ({
      ...s,
      listings: existing
        ? s.listings.map((l) => (l.id === listing.id ? listing : l))
        : [...s.listings, listing],
      // Saving the first property turns a traveller into a host and opens the Manage workspace.
      hostAccount: true,
      mode: "host",
    }));
    if (!hostAccount) toast("Witamy wśród gospodarzy! Przełącznik „Zarządzaj” jest już dostępny.");
    if (status === "active" && !existing && !needsReview)
      notify({
        icon: "sparkles",
        tone: "green",
        title: "Oferta opublikowana",
        text: `„${listing.title}” jest już widoczna dla gości.`,
        link: `listing/${listing.id}`,
      });
    toast(
      needsReview
        ? "Oferta wysłana do weryfikacji – pojawi się po zatwierdzeniu przez administratora"
        : status === "draft"
          ? "Szkic zapisany"
          : existing
            ? "Zmiany zostały zapisane"
            : "Gratulacje! Twoja oferta jest już widoczna",
    );
    navigate("host");
  }

  async function upload(files: FileList | null) {
    if (!files) return;
    const images = Array.from(files).filter((f) => f.type.startsWith("image/"));
    if (!images.length) return toast("Wybierz pliki graficzne (JPG lub PNG)", "error");
    const urls = await Promise.all(images.map(shrink));
    setD((current) => ({ ...current, images: [...current.images, ...urls].slice(0, 10) }));
    toast(`Dodano ${urls.length} ${urls.length === 1 ? "zdjęcie" : "zdjęcia"}`);
  }

  const toggle = <T,>(list: T[], item: T) =>
    list.includes(item) ? list.filter((x) => x !== item) : [...list, item];

  return (
    <main className="wizard">
      <aside className="wizard-steps">
        <button
          className="back-link"
          onClick={() => navigate(hostAccount ? "host" : "become-host")}
        >
          <Icon name="left" size={16} />
          {hostAccount ? "Panel gospodarza" : "Zostań gospodarzem"}
        </button>
        <h1>{existing ? "Edytuj obiekt" : "Dodaj swój obiekt"}</h1>
        <p className="muted">
          {existing
            ? existing.title
            : "Zajmie Ci to ok. 5 minut. Możesz w każdej chwili zapisać szkic."}
        </p>
        <ol>
          {steps.map((label, i) => (
            <li
              key={label}
              className={`${i === step ? "current" : ""} ${i < step && stepValid(i) ? "done" : ""}`}
            >
              <button
                onClick={() =>
                  (i <= step || errors.slice(0, i).every((e) => e.length === 0)) && setStep(i)
                }
              >
                <span>{i < step && stepValid(i) ? <Icon name="check" size={13} /> : i + 1}</span>
                {label}
              </button>
            </li>
          ))}
        </ol>
        <div className="wizard-progress">
          <i style={{ width: `${((step + 1) / steps.length) * 100}%` }} />
        </div>
      </aside>

      <section className="wizard-body">
        <div className="wizard-card">
          <p className="eyebrow">
            Krok {step + 1} z {steps.length}
          </p>
          <h2>
            {
              [
                "Jaki obiekt chcesz udostępnić?",
                "Gdzie się znajduje i jak jest urządzony?",
                "Co oferujesz gościom?",
                "Pokaż obiekt na zdjęciach",
                "Opisz obiekt i ustal cenę",
                "Sprawdź i opublikuj",
              ][step]
            }
          </h2>

          {step === 0 && (
            <>
              <div className="kind-grid">
                {kinds.map((k) => (
                  <button
                    key={k.kind}
                    className={d.kind === k.kind ? "selected" : ""}
                    onClick={() => set({ kind: k.kind })}
                  >
                    <Icon name={k.icon} size={26} />
                    <strong>{k.kind}</strong>
                    <small>{k.text}</small>
                  </button>
                ))}
              </div>
              <fieldset className="choice-group row">
                <legend>Co będzie dostępne dla gości?</legend>
                {(["Cały obiekt", "Pokój prywatny"] as const).map((s) => (
                  <label key={s} className={d.scope === s ? "checked" : ""}>
                    <input
                      type="radio"
                      checked={d.scope === s}
                      onChange={() => set({ scope: s })}
                    />
                    <span>
                      <strong>{s}</strong>
                      <small>
                        {s === "Cały obiekt"
                          ? "Goście mają całą przestrzeń dla siebie"
                          : "Goście mają własny pokój, części wspólne dzielą"}
                      </small>
                    </span>
                  </label>
                ))}
              </fieldset>
            </>
          )}

          {step === 1 && (
            <div className="form-grid">
              <label className="field span-2">
                <span>Nazwa oferty</span>
                <input
                  value={d.title}
                  onChange={(e) => set({ title: e.target.value })}
                  placeholder="np. Słoneczny apartament przy parku"
                  maxLength={60}
                />
                <small>{d.title.length}/60</small>
              </label>
              <label className="field">
                <span>Miasto</span>
                <input value={d.city} onChange={(e) => set({ city: e.target.value })} />
              </label>
              <label className="field">
                <span>Dzielnica / okolica</span>
                <input
                  value={d.district}
                  onChange={(e) => set({ district: e.target.value })}
                  placeholder="np. Żoliborz"
                />
              </label>
              <div className="span-2 counters">
                <Counter
                  label="Maksymalna liczba gości"
                  value={d.maxGuests}
                  min={1}
                  max={16}
                  onChange={(v) => set({ maxGuests: v })}
                />
                <Counter
                  label="Sypialnie"
                  value={d.bedrooms}
                  min={1}
                  max={10}
                  onChange={(v) => set({ bedrooms: v })}
                />
                <Counter
                  label="Łazienki"
                  value={d.bathrooms}
                  min={1}
                  max={6}
                  onChange={(v) => set({ bathrooms: v })}
                />
              </div>
              <p className="hint span-2">
                <Icon name="lock" size={14} />
                Dokładny adres udostępnimy gościom dopiero po potwierdzeniu rezerwacji.
              </p>
            </div>
          )}

          {step === 2 && (
            <>
              <div className="chip-grid">
                {allAmenities.map((a) => (
                  <button
                    key={a}
                    className={d.amenities.includes(a) ? "selected" : ""}
                    onClick={() => set({ amenities: toggle(d.amenities, a) })}
                  >
                    <Icon name={amenityIcons[a]} size={20} />
                    {a}
                    {d.amenities.includes(a) && (
                      <Icon name="check" size={14} className="chip-check" />
                    )}
                  </button>
                ))}
              </div>
              <div className="sub-section">
                <h3>
                  <Icon name="sparkles" size={16} />
                  Klimat obiektu <span className="tag">AI Vibe</span>
                </h3>
                <p className="muted small">
                  Pomaga gościom znaleźć Twój obiekt w wyszukiwaniu po klimacie.
                </p>
                <div className="vibe-chips">
                  {vibes.map((v) => (
                    <button
                      key={v}
                      className={d.vibes.includes(v) ? "selected" : ""}
                      onClick={() => set({ vibes: toggle(d.vibes, v) })}
                    >
                      {v}
                    </button>
                  ))}
                </div>
              </div>
            </>
          )}

          {step === 3 && (
            <>
              <label
                className="dropzone"
                onDragOver={(e) => e.preventDefault()}
                onDrop={(e) => {
                  e.preventDefault();
                  upload(e.dataTransfer.files);
                }}
              >
                <input
                  type="file"
                  accept="image/*"
                  multiple
                  onChange={(e) => upload(e.target.files)}
                />
                <Icon name="upload" size={26} />
                <strong>Przeciągnij zdjęcia lub kliknij, aby wybrać</strong>
                <small>JPG lub PNG, maks. 10 zdjęć. Pierwsze zdjęcie będzie okładką.</small>
              </label>
              {d.images.length > 0 && (
                <div className="photo-grid">
                  {d.images.map((src, i) => (
                    <div key={src + i} className="photo-thumb">
                      <img src={src} alt="" />
                      {i === 0 && <span className="cover-tag">Okładka</span>}
                      <div>
                        {i > 0 && (
                          <button
                            onClick={() =>
                              set({ images: [src, ...d.images.filter((_, x) => x !== i)] })
                            }
                            aria-label="Ustaw jako okładkę"
                            title="Ustaw jako okładkę"
                          >
                            <Icon name="star" size={13} />
                          </button>
                        )}
                        <button
                          onClick={() => set({ images: d.images.filter((_, x) => x !== i) })}
                          aria-label="Usuń zdjęcie"
                        >
                          <Icon name="trash" size={13} />
                        </button>
                      </div>
                    </div>
                  ))}
                </div>
              )}
              <div className="sub-section">
                <h3>Nie masz zdjęć pod ręką?</h3>
                <p className="muted small">Wybierz przykładowe zdjęcia, aby przetestować ofertę.</p>
                <div className="sample-grid">
                  {samplePhotos.map((src) => (
                    <button
                      key={src}
                      className={d.images.includes(src) ? "selected" : ""}
                      onClick={() =>
                        set({
                          images: d.images.includes(src)
                            ? d.images.filter((x) => x !== src)
                            : [...d.images, src].slice(0, 10),
                        })
                      }
                    >
                      <img src={src} alt="" />
                      {d.images.includes(src) && <Icon name="check" size={14} />}
                    </button>
                  ))}
                </div>
              </div>
            </>
          )}

          {step === 4 && (
            <div className="form-grid">
              <label className="field span-2">
                <span>Opis</span>
                <textarea
                  rows={5}
                  value={d.description}
                  onChange={(e) => set({ description: e.target.value })}
                  placeholder="Opisz, co wyróżnia Twój obiekt, okolicę i to, co goście pokochają."
                />
                <small>{d.description.trim().length} znaków · min. 50</small>
              </label>
              <label className="field">
                <span>Cena za noc</span>
                <div className="input-affix">
                  <input
                    type="number"
                    min={50}
                    value={d.price}
                    onChange={(e) => set({ price: Number(e.target.value) })}
                  />
                  <span>zł</span>
                </div>
              </label>
              <div className="ai-price">
                <Icon name="sparkles" size={18} />
                <div>
                  <strong>Sugerowana cena: {suggested} zł</strong>
                  <small>
                    Na podstawie {d.kind.toLowerCase()}ów w okolicy z podobnymi udogodnieniami.
                  </small>
                </div>
                <button
                  className="small-button"
                  disabled={d.price === suggested}
                  onClick={() => set({ price: suggested })}
                >
                  Zastosuj
                </button>
              </div>
              <div className="setting-row span-2">
                <div>
                  <strong>Natychmiastowa rezerwacja</strong>
                  <small>
                    Goście rezerwują bez czekania na Twoją akceptację. Zwiększa liczbę rezerwacji
                    średnio o 30%.
                  </small>
                </div>
                <Switch
                  label="Natychmiastowa rezerwacja"
                  checked={d.instant}
                  onChange={(v) => set({ instant: v })}
                />
              </div>
              <fieldset className="choice-group span-2">
                <legend>Zasady anulowania</legend>
                {(["Elastyczne", "Umiarkowane", "Restrykcyjne"] as const).map((c) => (
                  <label key={c} className={d.cancellation === c ? "checked" : ""}>
                    <input
                      type="radio"
                      checked={d.cancellation === c}
                      onChange={() => set({ cancellation: c })}
                    />
                    <span>
                      <strong>{c}</strong>
                      <small>
                        {c === "Elastyczne"
                          ? "Pełny zwrot do 24 h przed przyjazdem"
                          : c === "Umiarkowane"
                            ? "Pełny zwrot do 5 dni przed przyjazdem"
                            : "Zwrot 50% do 7 dni przed przyjazdem"}
                      </small>
                    </span>
                  </label>
                ))}
              </fieldset>
            </div>
          )}

          {step === 5 && (
            <div className="summary-layout">
              <div className="summary-preview">
                <p className="muted small">Tak goście zobaczą Twoją ofertę</p>
                <ListingCard
                  listing={{
                    ...build("active"),
                    images: d.images.length ? d.images : samplePhotos.slice(0, 1),
                  }}
                  active={false}
                  saved={false}
                  onHover={() => {}}
                  onSave={() => {}}
                />
              </div>
              <ul className="checklist">
                {steps.slice(0, 5).map((label, i) => (
                  <li key={label} className={stepValid(i) ? "ok" : "bad"}>
                    <Icon name={stepValid(i) ? "check" : "alert"} size={15} />
                    <span>
                      <strong>{label}</strong>
                      <small>{stepValid(i) ? "Gotowe" : errors[i][0]}</small>
                    </span>
                    {!stepValid(i) && (
                      <button className="text-link" onClick={() => setStep(i)}>
                        Uzupełnij
                      </button>
                    )}
                  </li>
                ))}
                <li className="ok">
                  <Icon name="shield" size={15} />
                  <span>
                    <strong>Weryfikacja</strong>
                    <small>Oferta zostanie sprawdzona automatycznie w ciągu 24 h.</small>
                  </span>
                </li>
              </ul>
            </div>
          )}

          {touched && errors[step].length > 0 && (
            <div className="form-errors" role="alert">
              {errors[step].map((e) => (
                <p key={e}>
                  <Icon name="alert" size={14} />
                  {e}
                </p>
              ))}
            </div>
          )}
        </div>

        <div className="wizard-footer">
          <button
            className="ghost-button"
            onClick={() => save(existing?.status === "active" ? "active" : "draft")}
          >
            {existing?.status === "active" ? "Zapisz i wyjdź" : "Zapisz szkic"}
          </button>
          <div>
            {step > 0 && (
              <button className="ghost-button" onClick={() => setStep(step - 1)}>
                <Icon name="left" size={16} />
                Wstecz
              </button>
            )}
            {step < steps.length - 1 ? (
              <button className="primary-button" onClick={next}>
                Dalej
                <Icon name="arrowRight" size={16} />
              </button>
            ) : (
              <button className="primary-button" onClick={() => save("active")}>
                <Icon name="check" size={16} />
                {existing?.status === "active" ? "Zapisz zmiany" : "Opublikuj ofertę"}
              </button>
            )}
          </div>
        </div>
      </section>
    </main>
  );
}
