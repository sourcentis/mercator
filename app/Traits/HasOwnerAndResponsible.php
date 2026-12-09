<?php

namespace App\Traits;

use App\Models\Entity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Owner entity (owner_id: the entity the object belongs to / is dedicated to — NetBox tenant)
 * and responsible entity (responsible_id: the entity administering it — NetBox owner).
 *
 * The relation is named responsibleEntity() because several models still carry a deprecated
 * free-text "responsible" column (kept read-only for one release).
 *
 * Models using this trait are listed in Entity::OWNED_MODELS.
 */
trait HasOwnerAndResponsible
{
    /** @return BelongsTo<Entity, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'owner_id');
    }

    /** @return BelongsTo<Entity, $this> */
    public function responsibleEntity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'responsible_id');
    }
}
