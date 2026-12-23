<?php

namespace App\Services;

use App\Models\School;

/**
 * Request-scoped current school tenant. Null school + platform=true = SaaS central host.
 */
class SchoolContext
{
    private ?int $id = null;

    private ?School $school = null;

    private bool $platform = false;

    public function id(): ?int
    {
        return $this->id;
    }

    public function school(): ?School
    {
        return $this->school;
    }

    public function isPlatform(): bool
    {
        return $this->platform;
    }

    public function set(?School $school, bool $platform = false): void
    {
        $this->platform = $platform;
        $this->school = $school;
        $this->id = $school?->id;
    }

    public function setId(?int $id): void
    {
        if ($id === null) {
            $this->id = null;
            $this->school = null;

            return;
        }

        $school = School::query()->find($id);
        $this->set($school, false);
    }

    /** @return array{id:?int,name:?string,slug:?string,status:?string,custom_domain:?string,is_platform:bool} */
    public function payload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->school?->name,
            'slug' => $this->school?->slug,
            'status' => $this->school?->status,
            'custom_domain' => $this->school?->custom_domain,
            'is_platform' => $this->platform,
        ];
    }
}
