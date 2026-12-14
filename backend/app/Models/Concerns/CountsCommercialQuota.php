<?php

namespace App\Models\Concerns;

use App\Services\Saas\AtomicQuota;

/** Guard the actual insert, not just a form check or a saving event. */
trait CountsCommercialQuota
{
    public function save(array $options = [])
    {
        if (!AtomicQuota::enabled() || $this->exists) return parent::save($options);
        return app(AtomicQuota::class)->createResource($this, self::COMMERCIAL_QUOTA, fn () => parent::save($options));
    }
}
