<?php

namespace Tests\Support;

use App\Models\User;
use App\Traits\Auditable;

/**
 * Modèle audité qui oublie de masquer ses secrets : cas que le trait doit couvrir seul.
 */
class AuditedUserWithoutHidden extends User
{
    use Auditable;

    protected $hidden = [];
}
