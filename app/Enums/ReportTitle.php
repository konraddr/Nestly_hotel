<?php

namespace App\Enums;

/**
 * Typy zgłoszeń. T90: dodane zgłoszenia ogólne do administratora (bez obiektu).
 */
enum ReportTitle: string
{
    // dotyczące obiektu / opinii
    case HotelNieOdpowiada = 'hotel_nie_odpowiada';
    case ToksycznyKomentarz = 'toksyczny_komentarz';
    case PodejrzanaOferta = 'podejrzana_oferta';

    // ogólne – trafiają do Super Admina
    case ProblemTechniczny = 'problem_techniczny';
    case Platnosci = 'platnosci';
    case Konto = 'konto';
    case Propozycja = 'propozycja';

    case Inne = 'inne';

    public function label(): string
    {
        return match ($this) {
            self::HotelNieOdpowiada => 'Gospodarz nie odpowiada',
            self::ToksycznyKomentarz => 'Obraźliwa opinia lub wiadomość',
            self::PodejrzanaOferta => 'Podejrzana lub nieprawdziwa oferta',
            self::ProblemTechniczny => 'Błąd w aplikacji',
            self::Platnosci => 'Płatności i zwroty',
            self::Konto => 'Konto i logowanie',
            self::Propozycja => 'Propozycja zmiany',
            self::Inne => 'Inne',
        };
    }

    /** Typy pokazywane przy zgłoszeniu dotyczącym konkretnego obiektu. */
    public static function forHotel(): array
    {
        return [self::HotelNieOdpowiada, self::PodejrzanaOferta, self::ToksycznyKomentarz, self::Inne];
    }

    /** Typy zgłoszeń ogólnych do administratora. */
    public static function general(): array
    {
        return [self::ProblemTechniczny, self::Platnosci, self::Konto, self::PodejrzanaOferta, self::ToksycznyKomentarz, self::Propozycja, self::Inne];
    }

    /** @return array<string, string> wartość => etykieta */
    public static function options(array $cases): array
    {
        return collect($cases)->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
