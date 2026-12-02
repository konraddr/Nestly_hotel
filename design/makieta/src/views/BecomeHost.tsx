import { money, samplePhotos } from "../data";
import { Icon, IconName } from "../icons";
import { navigate } from "../router";
import { useStore } from "../store";

const kinds: { slug: string; label: string; text: string; icon: IconName; photo: string }[] = [
  {
    slug: "hotel",
    label: "Hotel lub pensjonat",
    text: "Wiele pokoi, recepcja i zespół",
    icon: "door",
    photo: samplePhotos[4],
  },
  {
    slug: "dom",
    label: "Dom lub willa",
    text: "Cały dom tylko dla gości",
    icon: "home",
    photo: samplePhotos[1],
  },
  {
    slug: "apartament",
    label: "Apartament",
    text: "Mieszkanie, loft lub studio",
    icon: "building",
    photo: samplePhotos[0],
  },
  {
    slug: "pokoj",
    label: "Pokój",
    text: "Pokój w Twoim lokalu",
    icon: "bed",
    photo: samplePhotos[2],
  },
];

export function BecomeHost() {
  const { platform, hasHosting, setMode } = useStore();
  const example = 400 * 20;
  return (
    <main className="become-host">
      <section className="become-hero">
        <div>
          <span className="eyebrow">Zostań gospodarzem</span>
          <h1>Zacznij zarabiać na swoim miejscu</h1>
          <p>
            Dodaj hotel, dom, apartament albo pojedynczy pokój. Po publikacji pierwszego obiektu
            odblokujesz tryb <strong>Zarządzaj</strong> z rezerwacjami, czatem z gośćmi, raportami i
            zespołem.
          </p>
          <div className="become-stats">
            <span>
              <strong>{platform.commission}%</strong>
              <small>prowizji od rezerwacji</small>
            </span>
            <span>
              <strong>{money(example * (1 - platform.commission / 100))}</strong>
              <small>miesięcznie przy 20 nocach po {money(400)}</small>
            </span>
            <span>
              <strong>0 zł</strong>
              <small>za dodanie oferty</small>
            </span>
          </div>
        </div>
        <img src={samplePhotos[5]} alt="Jasne wnętrze apartamentu przygotowane dla gości" />
      </section>

      <h2 className="become-title">Co chcesz wynająć?</h2>
      <div className="become-kinds">
        {kinds.map((k) => (
          <button key={k.slug} onClick={() => navigate(`add-property/${k.slug}`)}>
            <img src={k.photo} alt="" />
            <span className="become-kind-body">
              <span className="menu-icon">
                <Icon name={k.icon} size={18} />
              </span>
              <span>
                <strong>{k.label}</strong>
                <small>{k.text}</small>
              </span>
              <Icon name="right" size={18} />
            </span>
          </button>
        ))}
      </div>

      <div className="become-steps">
        {(
          [
            [
              "edit",
              "Opisz obiekt",
              "Kreator przeprowadzi Cię przez lokalizację, udogodnienia i zdjęcia.",
            ],
            [
              "wallet",
              "Ustal cenę",
              `Minimalna cena za noc to ${money(platform.minPrice)}. Podpowiemy stawkę rynkową.`,
            ],
            [
              "shield",
              platform.reviewNewListings ? "Weryfikacja" : "Publikacja",
              platform.reviewNewListings
                ? "Nasz zespół sprawdzi ofertę przed publikacją."
                : "Oferta od razu trafia do wyszukiwarki.",
            ],
            ["home", "Zarządzaj", "Przełączaj się między Podróżuj a Zarządzaj jednym kliknięciem."],
          ] as [IconName, string, string][]
        ).map(([icon, title, text], i) => (
          <div key={title}>
            <span className="step-no">{i + 1}</span>
            <Icon name={icon} size={18} />
            <strong>{title}</strong>
            <small>{text}</small>
          </div>
        ))}
      </div>

      {hasHosting && (
        <p className="become-note">
          Masz już konto gospodarza.{" "}
          <button
            className="text-link"
            onClick={() => {
              setMode("host");
              navigate("host");
            }}
          >
            Przejdź do zarządzania
          </button>
        </p>
      )}
    </main>
  );
}
