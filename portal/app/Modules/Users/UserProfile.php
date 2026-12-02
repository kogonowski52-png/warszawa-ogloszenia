<?php

namespace App\Modules\Users;

use App\Modules\Locations\Location;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string|null $phone
 * @property int|null $location_id
 * @property string|null $bio
 * @property string|null $avatar_key
 * @property bool $is_public
 * @property bool $show_location
 * @property bool $email_activity
 * @property bool $email_messages
 */
final class UserProfile extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'show_location' => 'boolean', 'email_activity' => 'boolean', 'email_messages' => 'boolean'];
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
