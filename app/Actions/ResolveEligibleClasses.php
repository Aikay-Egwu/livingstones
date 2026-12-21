<?php

namespace App\Actions;

use App\Models\ClassRoom;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Resolves which active classes a child is eligible for based on their age.
 */
class ResolveEligibleClasses
{
    /**
     * Active classes whose age range includes the child's current age.
     *
     * @return Collection<int, ClassRoom>
     */
    public function handle(CarbonInterface $dateOfBirth): Collection
    {
        $age = $dateOfBirth->age;

        return ClassRoom::query()
            ->active()
            ->where('min_age', '<=', $age)
            ->where('max_age', '>=', $age)
            ->orderBy('min_age')
            ->orderBy('id')
            ->get();
    }

    /**
     * The single class recommended for the child, if any.
     */
    public function recommended(CarbonInterface $dateOfBirth): ?ClassRoom
    {
        return $this->handle($dateOfBirth)->first();
    }

    /**
     * Whether the given class accepts a child of this age.
     */
    public function isEligible(CarbonInterface $dateOfBirth, int $classId): bool
    {
        return $this->handle($dateOfBirth)->contains(fn (ClassRoom $class) => $class->id === $classId);
    }
}
