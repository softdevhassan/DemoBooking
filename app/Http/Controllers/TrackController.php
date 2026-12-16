<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bilty;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class TrackController extends Controller
{
    public function index(Request $request): View
    {
        $token = trim((string) $request->query('b', ''));
        $biltyNo = trim((string) $request->query('bilty_no', ''));
        $searched = $token !== '' || $biltyNo !== '';

        $bilty = null;
        if ($token !== '') {
            $bilty = $this->baseQuery()->where('public_token', $token)->first();
        } elseif ($biltyNo !== '') {
            $bilty = $this->baseQuery()->where('bilty_no', $biltyNo)->latest('id')->first();
        }

        $statusLabel = $this->resolveStatusLabel($bilty);

        return view('track.index', compact('bilty', 'token', 'biltyNo', 'searched', 'statusLabel'));
    }

    private function baseQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return Bilty::query()->with([
            'city',
            'forwardedCity',
            'branch',
            'sender',
            'receiver',
            'challan.vehicle',
            'challan.dispatch',
            'entries.item',
            'entries.packingUnit',
        ]);
    }

    private function resolveStatusLabel(?Bilty $bilty): string
    {
        if (! $bilty) {
            return 'Pending';
        }

        if ($bilty->is_cancelled) {
            return 'Cancelled';
        }

        if ($bilty->received_datetime !== null) {
            return 'Delivered at Warehouse';
        }

        if ($bilty->challan?->dispatch?->status === 'DISPATCHED') {
            return 'In Transit';
        }

        if ($bilty->challan !== null) {
            return 'Dispatched';
        }

        return 'Pending';
    }
}
