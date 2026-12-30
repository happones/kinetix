<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tours;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Seen-state endpoints for the `database` tours driver: marking is idempotent,
 * reset re-arms the tour (a "replay tour" affordance). Only registered when
 * `kinetix.tours.driver` is `database`; the `local` driver never calls home.
 */
class TourController
{
    public function seen(Request $request): JsonResponse
    {
        TourState::markSeen($request->user(), $this->tourId($request));

        return response()->json(['status' => 'success']);
    }

    public function reset(Request $request): JsonResponse
    {
        TourState::forget($request->user(), $this->tourId($request));

        return response()->json(['status' => 'success']);
    }

    /**
     * The tour id from the route, validated against the registry so arbitrary
     * strings never reach storage.
     */
    protected function tourId(Request $request): string
    {
        // Resolve by name (not positionally): with teams enabled the route
        // gains a leading `{current_team}` param.
        $tour = app(TourRegistry::class)->tours()[(string) $request->route('tour')] ?? null;

        abort_if($tour === null, 404);

        // Stored per version: bumping version() shows the tour again.
        return $tour->seenKey();
    }
}
