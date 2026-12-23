<?php

namespace App\Services;

use App\Models\Branch;

/**
 * Request-scoped current campus/branch. When id is set, BelongsToBranch models are filtered.
 * Null id means "all branches" (admins who can switch and chose All).
 */
class BranchContext
{
    private ?int $id = null;

    private ?Branch $branch = null;

    private bool $canSwitch = false;

    private bool $canViewAll = false;

    /** @var list<array{id:int,name:string,code:string,is_default:bool}> */
    private array $available = [];

    public function id(): ?int
    {
        return $this->id;
    }

    public function branch(): ?Branch
    {
        return $this->branch;
    }

    public function canSwitch(): bool
    {
        return $this->canSwitch;
    }

    /** @return list<array{id:int,name:string,code:string,is_default:bool}> */
    public function available(): array
    {
        return $this->available;
    }

    public function set(?int $id, bool $canSwitch = false, array $available = [], bool $canViewAll = false): void
    {
        $this->canSwitch = $canSwitch;
        $this->canViewAll = $canViewAll;
        $this->available = $available;

        if ($id === null) {
            $this->id = null;
            $this->branch = null;

            return;
        }

        $branch = Branch::query()->find($id);
        if (! $branch || ! $branch->is_active) {
            $this->id = null;
            $this->branch = null;

            return;
        }

        $this->id = $branch->id;
        $this->branch = $branch;
    }

    /** Payload shared to Inertia for the branch switcher. */
    public function payload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->branch?->name,
            'code' => $this->branch?->code,
            'can_switch' => $this->canSwitch,
            'can_view_all' => $this->canViewAll,
            'available' => $this->available,
        ];
    }
}
