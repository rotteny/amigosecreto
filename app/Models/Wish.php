<?php

namespace App\Models;

use Database\Factories\WishFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $participant_id
 * @property string $title
 * @property string|null $description
 * @property list<string> $links
 */
#[Fillable(['title', 'description', 'links'])]
class Wish extends Model
{
    /** @use HasFactory<WishFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $attributes = ['description' => null];

    protected function casts(): array
    {
        return ['title' => 'encrypted', 'description' => 'encrypted', 'links' => 'encrypted:array'];
    }

    /** @return BelongsTo<Participant, $this> */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }
}
