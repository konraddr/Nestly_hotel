<?php

namespace App\Services;

use App\Enums\UserPermission;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class ChatRecipientService
{
    /**
     * @return Collection<int, User>
     */
    public function receiversForHotel(Hotel $hotel, User $currentUser): Collection
    {
        $hotel->loadMissing(['owner', 'workers']);

        $receivers = $this->actsAsHotelStaff($currentUser, $hotel)
            ? $this->guestReceivers($hotel)
            : $this->hostReceiver($hotel);

        return $receivers
            ->unique('id')
            ->reject(fn (User $user) => $user->id === $currentUser->id)
            ->filter(fn (User $user) => ! $user->isBanned())
            ->sortBy('name')
            ->values();
    }

    public function defaultReceiverId(Hotel $hotel, Collection $receivers, User $currentUser): ?int
    {
        $lastInbound = Message::query()
            ->where('hotel_id', $hotel->id)
            ->where('receiver_id', $currentUser->id)
            ->latest('id')
            ->first();

        if (
            $lastInbound !== null
            && $receivers->contains('id', $lastInbound->sender_id)
        ) {
            return $lastInbound->sender_id;
        }

        return $receivers->first()?->id;
    }

    private function actsAsHotelStaff(User $user, Hotel $hotel): bool
    {
        if ($user->hasPermission(UserPermission::Administrator)) {
            return true;
        }

        if ($hotel->owner_id === $user->id) {
            return true;
        }

        return $hotel->workers->contains('id', $user->id);
    }

    /**
     * @return Collection<int, User>
     */
    private function hostReceiver(Hotel $hotel): Collection
    {
        $receivers = new Collection;

        if ($hotel->owner !== null) {
            $receivers->push($hotel->owner);
        }

        return $receivers;
    }

    /**
     * @return Collection<int, User>
     */
    private function guestReceivers(Hotel $hotel): Collection
    {
        $staffIds = $this->staffIds($hotel);

        $guestIds = $this->bookingGuestIds($hotel)
            ->merge($this->messageParticipantIds($hotel))
            ->unique()
            ->reject(fn (int $id) => $staffIds->contains($id))
            ->values();

        if ($guestIds->isEmpty()) {
            return new Collection;
        }

        return User::query()
            ->whereIn('id', $guestIds)
            ->get();
    }

    /**
     * @return SupportCollection<int, int>
     */
    private function staffIds(Hotel $hotel): SupportCollection
    {
        return $hotel->workers
            ->pluck('id')
            ->push($hotel->owner_id)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    /**
     * @return SupportCollection<int, int>
     */
    private function bookingGuestIds(Hotel $hotel): SupportCollection
    {
        return Booking::query()
            ->whereHas('room', fn ($rooms) => $rooms->where('hotel_id', $hotel->id))
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    /**
     * @return SupportCollection<int, int>
     */
    private function messageParticipantIds(Hotel $hotel): SupportCollection
    {
        return Message::query()
            ->where('hotel_id', $hotel->id)
            ->get(['sender_id', 'receiver_id'])
            ->flatMap(fn (Message $message) => [(int) $message->sender_id, (int) $message->receiver_id])
            ->unique()
            ->values();
    }
}
