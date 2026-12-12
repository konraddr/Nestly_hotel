<?php

namespace App\Http\Controllers;

use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\Message;
use App\Models\User;
use App\Services\ChatRecipientService;
use App\Services\HotelAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function __construct(
        private readonly ChatRecipientService $chatRecipientService,
        private readonly HotelAccessService $hotelAccess,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('messages.inbox', [
            'conversations' => $this->conversationsFor($user),
            'activeHotel' => null,
            'activePeerId' => null,
            'receivers' => collect(),
            'defaultReceiverId' => null,
            'isHostInbox' => $this->isHostSide($user),
        ]);
    }

    public function show(Request $request, Hotel $hotel): View
    {
        $this->authorize('viewAny', [Message::class, $hotel]);

        $user = $request->user();
        $receivers = $this->chatRecipientService->receiversForHotel($hotel, $user);

        $peerId = $request->filled('peer') ? (int) $request->query('peer') : null;
        $defaultReceiverId = $peerId !== null && $receivers->contains('id', $peerId)
            ? $peerId
            : $this->chatRecipientService->defaultReceiverId($hotel, $receivers, $user);

        return view('messages.inbox', [
            'conversations' => $this->conversationsFor($user),
            'activeHotel' => $hotel,
            'activePeerId' => $peerId,
            'receivers' => $receivers,
            'defaultReceiverId' => $defaultReceiverId,
            'isHostInbox' => $this->isHostSide($user),
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function conversationsFor(User $user): Collection
    {
        if ($this->isHostSide($user)) {
            return $this->hostConversations($user);
        }

        return $this->guestConversations($user);
    }

    private function isHostSide(User $user): bool
    {
        return $user->hasPermission(
            UserPermission::Administrator,
            UserPermission::Owner,
            UserPermission::Worker,
        ) || $user->workerHotels()->exists();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function guestConversations(User $user): Collection
    {
        $messages = Message::query()
            ->forParticipant($user->id)
            ->with(['hotel.owner', 'hotel.photos', 'sender:id,name,last_name', 'receiver:id,name,last_name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return $messages
            ->groupBy('hotel_id')
            ->map(function (Collection $hotelMessages) use ($user) {
                /** @var Message $last */
                $last = $hotelMessages->first();
                $hotel = $last->hotel;
                if ($hotel === null) {
                    return null;
                }

                $peer = $last->sender_id === $user->id ? $last->receiver : $last->sender;
                $unread = $hotelMessages
                    ->where('receiver_id', $user->id)
                    ->where('is_read', false)
                    ->count();

                return $this->conversationPayload(
                    key: (string) $hotel->id,
                    hotel: $hotel,
                    peer: $peer,
                    last: $last,
                    unread: $unread,
                    title: $hotel->name,
                    roleLabel: 'Gospodarz',
                    subtitle: 'Gospodarz · '.$hotel->city,
                    url: route('inbox.show', $hotel),
                    currentUserId: $user->id,
                );
            })
            ->filter()
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function hostConversations(User $user): Collection
    {
        $hotelIds = $this->hotelAccess->hotelsForUser($user)->pluck('id');

        if ($hotelIds->isEmpty()) {
            return collect();
        }

        $messages = Message::query()
            ->whereIn('hotel_id', $hotelIds)
            ->forParticipant($user->id)
            ->with(['hotel.photos', 'sender:id,name,last_name', 'receiver:id,name,last_name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return $messages
            ->groupBy(function (Message $message) use ($user) {
                $peerId = $message->sender_id === $user->id
                    ? $message->receiver_id
                    : $message->sender_id;

                return $message->hotel_id.'-'.$peerId;
            })
            ->map(function (Collection $threadMessages) use ($user) {
                /** @var Message $last */
                $last = $threadMessages->first();
                $hotel = $last->hotel;
                if ($hotel === null) {
                    return null;
                }

                $peer = $last->sender_id === $user->id ? $last->receiver : $last->sender;
                if ($peer === null || $peer->id === $user->id) {
                    return null;
                }

                $unread = $threadMessages
                    ->where('receiver_id', $user->id)
                    ->where('is_read', false)
                    ->count();

                return $this->conversationPayload(
                    key: $hotel->id.'-'.$peer->id,
                    hotel: $hotel,
                    peer: $peer,
                    last: $last,
                    unread: $unread,
                    title: trim($peer->name.' '.($peer->last_name ?? '')),
                    roleLabel: 'Gość',
                    subtitle: 'Gość · '.$hotel->name,
                    url: route('inbox.show', ['hotel' => $hotel, 'peer' => $peer->id]),
                    currentUserId: $user->id,
                );
            })
            ->filter()
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function conversationPayload(
        string $key,
        Hotel $hotel,
        ?User $peer,
        Message $last,
        int $unread,
        string $title,
        string $roleLabel,
        string $subtitle,
        string $url,
        int $currentUserId,
    ): array {
        $name = $peer?->name ?? $title;

        return [
            'key' => $key,
            'hotel_id' => $hotel->id,
            'peer_id' => $peer?->id,
            'title' => $title,
            'role_label' => $roleLabel,
            'subtitle' => $subtitle,
            'initials' => $this->initials($name),
            'preview' => $last->content,
            'last_from_me' => $last->sender_id === $currentUserId,
            'last_at' => $last->created_at,
            'unread' => $unread,
            'url' => $url,
            'hotel' => $hotel,
            'peer' => $peer,
        ];
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $first = mb_substr($parts[0] ?? '?', 0, 1);
        $second = mb_substr($parts[1] ?? ($parts[0] ?? '?'), 0, 1);

        return mb_strtoupper($first.$second);
    }
}
