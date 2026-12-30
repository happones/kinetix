<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tours;

use Happones\Kinetix\Support\Concerns\OwnedByModelType;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A user's per-tour "seen" record for the `database` tours driver (the
 * `local` driver keeps this in the browser's localStorage instead).
 */
class TourState extends Model
{
    use OwnedByModelType;

    protected $table = 'kinetix_tour_state';

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'user_type', 'tour_id', 'seen_at'];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'seen_at' => 'datetime',
    ];

    /**
     * What the user has already seen, as {@see Tour::seenKey()}s.
     *
     * @return list<string>
     */
    public static function seenBy(Authenticatable $user): array
    {
        $rows = $user instanceof Model ? static::ownedRows($user) : static::rowsOf($user)->get();

        return $rows->whereNotNull('seen_at')
            ->map(static fn (self $row): string => (string) $row->getAttribute('tour_id'))
            ->values()
            ->all();
    }

    public static function markSeen(Authenticatable $user, string $tour): void
    {
        $user instanceof Model
            ? static::updateOrCreateOwned($user, ['tour_id' => $tour], ['seen_at' => now()])
            : static::query()->updateOrCreate(
                ['user_id' => $user->getAuthIdentifier(), 'tour_id' => $tour],
                ['seen_at' => now()],
            );
    }

    public static function forget(Authenticatable $user, string $tour): void
    {
        static::rowsOf($user)->where('tour_id', $tour)->delete();
    }

    /**
     * A user that isn't a model (the `database` user provider) has no type.
     *
     * @return Builder<static>
     */
    protected static function rowsOf(Authenticatable $user): Builder
    {
        return $user instanceof Model
            ? static::ownedBy($user)
            : static::query()->where('user_id', $user->getAuthIdentifier());
    }
}
