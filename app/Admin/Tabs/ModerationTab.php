<?php

namespace App\Admin\Tabs;

use App\Enums\HotelStatus;
use App\Models\Hotel;
use App\Models\Setting;

class ModerationTab
{
    public function data(): array
    {
        $status = request('status', HotelStatus::Pending->value);
        $allowed = array_map(fn (HotelStatus $case) => $case->value, HotelStatus::cases());

        if (! in_array($status, $allowed, true)) {
            $status = HotelStatus::Pending->value;
        }

        $counts = [];
        foreach (HotelStatus::cases() as $case) {
            $counts[$case->value] = Hotel::query()->where('status', $case)->count();
        }

        $hotels = Hotel::query()
            ->with(['owner', 'photos', 'amenities'])
            ->withCount(['photos', 'amenities', 'rooms'])
            ->withMin('rooms as min_price', 'price_per_night')
            ->where('status', $status)
            ->latest()
            ->get();

        return [
            'status' => $status,
            'counts' => $counts,
            'hotels' => $hotels,
            'minPrice' => (float) Setting::get('min_price', 50),
            'reviewNewListings' => Setting::get('review_new_listings') == '1',
        ];
    }
}
