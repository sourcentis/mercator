<?php

namespace App\Models;

use App\Contracts\HasIconContract;
use App\Contracts\HasPrefix;
use App\Contracts\HasUniqueIdentifierContract;
use App\Factories\StorageDeviceFactory;
use App\Traits\Auditable;
use App\Traits\Blameable;
use App\Traits\HasCartographers;
use App\Traits\HasIcon;
use App\Traits\HasOwnerAndResponsible;
use App\Traits\HasPerimeter;
use App\Traits\HasUniqueIdentifier;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * App\StorageDevice
 */
class StorageDevice extends Model implements HasIconContract, HasPrefix, HasUniqueIdentifierContract
{
    use Auditable, Blameable, HasFactory, HasIcon, HasUniqueIdentifier, SoftDeletes;
    use HasCartographers;
    use HasOwnerAndResponsible;
    use HasPerimeter;

    public $table = 'storage_devices';

    public static string $prefix = 'STORAGE_';

    public static string $icon = '/images/storagedev.png';

    public static array $searchable = [
        'name',
        'description',
        'address_ip',
        'type',
        'attributes',
        'serial_number',
    ];

    protected array $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $fillable = [
        'owner_id',
        'responsible_id',
        'perimeter_id',
        'ext_refs',
        'name',
        'type',
        'attributes',
        'description',
        'icon_id',
        'address_ip',
        'site_id',
        'building_id',
        'bay_id',

        // Lifecycle
        'install_date',
        'warranty_end_date',
        'end_of_life_date',
        'manufacturer',
        'model',
        'serial_number',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected static function newFactory(): Factory
    {
        return StorageDeviceFactory::new();
    }

    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'site_id');
    }

    /** @return BelongsTo<Building, $this> */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class, 'building_id');
    }

    /** @return BelongsTo<Bay, $this> */
    public function bay(): BelongsTo
    {
        return $this->belongsTo(Bay::class, 'bay_id');
    }

    /** @return BelongsToMany<Backup, $this> */
    public function backups(): BelongsToMany
    {
        return $this->belongsToMany(Backup::class, 'backup_storage_device');
    }

    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    /** @param Builder<static> $query */
    public function scopeMaturityLevel1(Builder $query): Builder
    {
        return $query
            ->whereNotNull('description')
            ->whereNotNull('site_id');
    }
}
