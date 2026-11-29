<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** @var list<string> */
    protected const ACTIVE_PLANT_STATUSES = ['pembibitan', 'pertumbuhan', 'siap_panen'];

    /** @var list<string> */
    protected const DELETED_PLANT_STATUSES = ['deleted', 'dihapus', 'nonaktif', 'inactive'];

    /**
     * @param  array<string, mixed>  $plant
     */
    protected function isPlantDeleted(array $plant): bool
    {
        $status = strtolower(trim((string) ($plant['status'] ?? '')));

        return in_array($status, self::DELETED_PLANT_STATUSES, true);
    }

    /**
     * @param  array<string, mixed>  $plant
     */
    protected function isPlantActive(array $plant): bool
    {
        if ($this->isPlantDeleted($plant)) {
            return false;
        }

        return in_array((string) ($plant['status'] ?? ''), self::ACTIVE_PLANT_STATUSES, true);
    }

    /**
     * @param  array<int, mixed>  $plants
     * @return array<int, array<string, mixed>>
     */
    protected function filterNonDeletedPlants(array $plants): array
    {
        return array_values(array_filter(
            $plants,
            fn ($p): bool => is_array($p) && !$this->isPlantDeleted($p)
        ));
    }

    /**
     * @param  array<int, mixed>  $plants
     * @return array<int, array<string, mixed>>
     */
    protected function filterActivePlants(array $plants): array
    {
        return array_values(array_filter(
            $plants,
            fn ($p): bool => is_array($p) && $this->isPlantActive($p)
        ));
    }
}
