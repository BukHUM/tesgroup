<?php

namespace Tests\Unit;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Tests\TestCase;

class UserActiveRolesCacheTest extends TestCase
{
    public function test_cached_active_roles_from_loaded_roles_does_not_poison_refresh(): void
    {
        $active = new Role(['name' => 'พนักงานปฏิบัติการ', 'inactive' => 0]);
        $active->id = 10;
        $inactive = new Role(['name' => 'เก่า', 'inactive' => 1]);
        $inactive->id = 11;

        $user = new User;
        $user->id = 1;
        $user->exists = true;
        $user->setRelation('roles', new EloquentCollection([$active, $inactive]));

        // Triggers cachedActiveRoles() via hasPrivilegedWebRole / hierarchy checks.
        $this->assertFalse($user->hasPrivilegedWebRole());

        $this->assertArrayNotHasKey(
            'active_roles',
            $user->getRelations(),
            'Must not setRelation(active_roles) — refresh() would try to reload it and throw.',
        );

        // Simulate what Model::refresh() does: reload every loaded relation by name.
        $relationNames = collect($user->getRelations())
            ->keys()
            ->all();

        foreach ($relationNames as $name) {
            $this->assertTrue(
                method_exists($user, $name),
                "Relation [{$name}] must be a real method so refresh()/load() works.",
            );
        }
    }

    public function test_active_roles_relationship_method_exists(): void
    {
        $user = new User;
        $relation = $user->activeRoles();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsToMany::class,
            $relation,
        );
    }
}
