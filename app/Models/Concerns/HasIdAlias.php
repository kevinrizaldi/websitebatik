<?php

namespace App\Models\Concerns;

trait HasIdAlias
{
    /**
     * Sertakan atribut virtual `id` saat model diserialisasi ke array/JSON
     * agar view Blade dan API tetap kompatibel meskipun PK memakai `id_<entitas>`.
     */
    public function initializeHasIdAlias(): void
    {
        if (! in_array('id', $this->appends, true)) {
            $this->appends[] = 'id';
        }
    }

    /**
     * Alias pembacaan properti `id` yang meneruskan ke Primary Key model.
     */
    public function getIdAttribute(): mixed
    {
        return $this->attributes[$this->getKeyName()] ?? null;
    }
}
