<?php

/*
 * This file is part of ramon/classifieds.
 */

namespace ErnestDefoe\Classifieds;

use Carbon\Carbon;
use Flarum\Database\AbstractModel;
use Flarum\Discussion\Discussion;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $discussion_id
 * @property string|null $label
 * @property string $status
 * @property float|null $price
 * @property float|null $price_max
 * @property string|null $currency
 * @property string|null $location
 * @property Carbon|null $sold_at
 * @property Carbon|null $bumped_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $seatmap_id
 * @property string|null $section
 * @property string|null $row
 * @property string|null $seats
 * @property array|null $screenshots
 * @property SeatMap|null $seatMap
 * @property Discussion $discussion
 */
class Listing extends AbstractModel
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SOLD = 'sold';
    public const STATUS_COMPLETED = 'completed';

    public const LABEL_ISO = 'iso';
    public const LABEL_WTB = 'wtb';
    public const LABEL_WTS = 'wts';
    public const LABEL_TRADE = 'trade';

    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_SOLD, self::STATUS_COMPLETED];
    public const LABELS = [self::LABEL_ISO, self::LABEL_WTB, self::LABEL_WTS, self::LABEL_TRADE];

    protected $table = 'classifieds_listings';

    protected $primaryKey = 'discussion_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $casts = [
        'discussion_id' => 'int',
        'price' => 'float',
        'price_max' => 'float',
        'sold_at' => 'datetime',
        'bumped_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'screenshots' => 'array',
        'seatmap_id' => 'int',
    ];

    protected $fillable = [
        'label',
        'status',
        'price',
        'price_max',
        'currency',
        'location',
        'section',
        'row',
        'seats',
        'seatmap_id',
        'sold_at',
        'bumped_at',
        'screenshots',
    ];

    /**
     * "Section 114, Row 12, Seats 4-7" — only the parts that were filled in.
     *
     * 🚨 Returns null rather than an empty string when there is nothing, so a
     * template can test it directly instead of rendering an empty line with a
     * ticket icon beside it.
     */
    public function seatDisplay(): ?string
    {
        $parts = [];

        if (filled($this->section)) {
            $parts[] = 'Section '.$this->section;
        }
        if (filled($this->row)) {
            $parts[] = 'Row '.$this->row;
        }
        if (filled($this->seats)) {
            $parts[] = 'Seats '.$this->seats;
        }

        return $parts ? implode(', ', $parts) : null;
    }

    public function hasSeatInfo(): bool
    {
        return filled($this->section) || filled($this->row) || filled($this->seats);
    }

    public function imageUrls(): array
    {
        $screenshots = is_array($this->screenshots) ? $this->screenshots : [];

        return array_values(array_map(
            fn (string $filename) => '/assets/classifieds/'.$filename,
            $screenshots
        ));
    }

    public function seatMap(): BelongsTo
    {
        return $this->belongsTo(SeatMap::class, 'seatmap_id');
    }

    /**
     * Where on this listing's stadium chart the seats are, or null.
     *
     * 🚨 Null unless BOTH a ground was chosen and that exact section was traced
     * on it. Everything else falls back to the seller's own words, which are at
     * least honest — a star placed by guesswork would be believed over the text
     * and could send a buyer to the opposite side of the ground.
     *
     * @return array{x: float, y: float}|null
     */
    public function seatPoint(): ?array
    {
        if (! $this->seatmap_id || blank($this->section)) {
            return null;
        }

        return $this->seatMap?->locate($this->section);
    }

    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class, 'discussion_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isSold(): bool
    {
        return $this->status === self::STATUS_SOLD;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function markSold(): static
    {
        $this->status = self::STATUS_SOLD;
        $this->sold_at = Carbon::now();

        return $this;
    }

    public function markCompleted(): static
    {
        $this->status = self::STATUS_COMPLETED;
        $this->sold_at = $this->sold_at ?? Carbon::now();

        return $this;
    }

    public function reopen(): static
    {
        $this->status = self::STATUS_ACTIVE;
        $this->sold_at = null;

        return $this;
    }

    public function bump(): static
    {
        $this->bumped_at = Carbon::now();

        return $this;
    }
}
