<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\HostVerification;
use App\Models\Report;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Dziennik zdarzeń: nasłuchuje logowań i zmian w najważniejszych modelach
 * i zapisuje je do tabeli audit_logs (panel administratora → „Dziennik”).
 * W konsoli (seedy, scheduler, testy) nic nie jest zapisywane.
 */
class AuditServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        $name = fn (?User $user) => $user ? trim($user->name.' '.($user->last_name ?? '')).' ('.$user->email.')' : 'nieznany użytkownik';

        // ---- konta ----
        Event::listen(Login::class, fn (Login $e) => AuditLog::record(
            'konto', 'auth.login', 'Logowanie: '.$name($e->user), $e->user, $e->user->getAuthIdentifier()
        ));
        Event::listen(Logout::class, fn (Logout $e) => $e->user ? AuditLog::record(
            'konto', 'auth.logout', 'Wylogowanie: '.$name($e->user), $e->user, $e->user->getAuthIdentifier()
        ) : null);
        Event::listen(Failed::class, fn (Failed $e) => AuditLog::record(
            'konto', 'auth.failed', 'Nieudane logowanie na adres '.($e->credentials['email'] ?? '—'), null, null
        ));
        Event::listen(Registered::class, fn (Registered $e) => AuditLog::record(
            'konto', 'auth.registered', 'Nowe konto: '.$name($e->user), $e->user, $e->user->getAuthIdentifier()
        ));

        User::updated(function (User $user) use ($name) {
            if ($user->wasChanged('permission')) {
                $label = $user->permission?->label() ?? (string) $user->permission;
                AuditLog::record('moderacja', 'user.permission', 'Zmiana roli konta '.$name($user).' na: '.$label, $user);
            }
            if ($user->wasChanged('two_factor_confirmed_at')) {
                AuditLog::record('konto', 'user.2fa', ($user->two_factor_confirmed_at ? 'Włączono' : 'Wyłączono').' weryfikację dwuetapową: '.$name($user), $user);
            }
        });

        // ---- rezerwacje ----
        Booking::created(fn (Booking $b) => AuditLog::record(
            'rezerwacja', 'booking.created',
            sprintf('Nowa rezerwacja #%d (%s – %s), status: %s', $b->id, $b->check_in?->format('d.m.Y'), $b->check_out?->format('d.m.Y'), $b->status?->label()),
            $b
        ));
        Booking::updated(function (Booking $b) {
            if ($b->wasChanged('status')) {
                AuditLog::record('rezerwacja', 'booking.status', sprintf('Rezerwacja #%d: status zmieniony na „%s”', $b->id, $b->status?->label()), $b);
            }
            if ($b->wasChanged('payment_status')) {
                AuditLog::record('rezerwacja', 'booking.payment', sprintf('Rezerwacja #%d: płatność „%s”', $b->id, $b->payment_status?->label()), $b);
            }
        });

        // ---- oferty ----
        Hotel::created(fn (Hotel $h) => AuditLog::record('oferta', 'hotel.created', 'Dodano obiekt „'.$h->name.'” ('.$h->city.')', $h));
        Hotel::updated(function (Hotel $h) {
            if ($h->wasChanged('status')) {
                AuditLog::record('moderacja', 'hotel.status', 'Obiekt „'.$h->name.'”: status „'.($h->status?->label() ?? $h->status).'”', $h);
            }
        });
        Hotel::deleted(fn (Hotel $h) => AuditLog::record('oferta', 'hotel.deleted', 'Usunięto obiekt „'.$h->name.'”', null));

        // ---- moderacja ----
        Review::updated(function (Review $r) {
            if ($r->wasChanged('is_banned')) {
                AuditLog::record('moderacja', 'review.banned', ($r->is_banned ? 'Ukryto' : 'Przywrócono').' opinię #'.$r->id, $r);
            }
        });
        Report::created(fn (Report $r) => AuditLog::record('moderacja', 'report.created', 'Nowe zgłoszenie #'.$r->id, $r));
        Report::updated(function (Report $r) {
            if ($r->wasChanged('status')) {
                AuditLog::record('moderacja', 'report.status', 'Zgłoszenie #'.$r->id.': „'.($r->status?->label() ?? $r->status).'”', $r);
            }
        });

        // ---- weryfikacja gospodarzy (T85) ----
        HostVerification::created(fn (HostVerification $v) => AuditLog::record(
            'konto', 'host_verification.created',
            'Wniosek o weryfikację gospodarza ('.$v->typeLabel().'): '.($v->company_name ?: $v->full_name).($v->nip ? ', NIP '.$v->formattedNip() : ''),
            $v
        ));
        HostVerification::updated(function (HostVerification $v) {
            if ($v->wasChanged('status')) {
                AuditLog::record('moderacja', 'host_verification.status',
                    'Weryfikacja gospodarza „'.($v->company_name ?: $v->full_name).'”: '.$v->statusLabel()
                    .($v->isRejected() ? ' – '.$v->rejection_reason : ''),
                    $v
                );
            }
        });

        // ---- platforma ----
        Setting::saved(function (Setting $s) {
            if ($s->wasRecentlyCreated || $s->wasChanged('value')) {
                AuditLog::record('platforma', 'setting.saved', 'Ustawienie platformy „'.$s->key.'” = '.mb_substr((string) $s->value, 0, 80), null);
            }
        });
    }
}
