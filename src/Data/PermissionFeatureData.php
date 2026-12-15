<?php

declare(strict_types=1);

namespace Happones\Kinetix\Data;

use Happones\Kinetix\Permissions\Feature;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class PermissionFeatureData extends Data
{
    /**
     * @param array<int, array{key: string, label: string, permission: string, grantable: bool}> $abilities
     */
    public function __construct(
        public string $name,
        public string $label,
        public array $abilities,
        /** Optional section title for the role-management UIs. */
        public ?string $group = null,
    ) {}

    /**
     * @param (callable(string): bool)|null $grantable whether the viewer may put a permission on a role; null = yes
     */
    public static function fromFeature(Feature $feature, ?callable $grantable = null): self
    {
        $abilities = [];

        foreach ($feature->getAbilities() as $key => $label) {
            $permission = "{$feature->name}.{$key}";

            $abilities[] = [
                'key'        => $key,
                'label'      => $label,
                'permission' => $permission,
                'grantable'  => $grantable === null || $grantable($permission),
            ];
        }

        return new self($feature->name, $feature->getLabel(), $abilities, $feature->getGroup());
    }
}
