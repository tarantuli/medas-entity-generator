<?php

declare(strict_types=1);

namespace Medas\EntityGenerator\ConfigOptions;

use Medas\Core\{Attributes\Service, Interfaces\ConfigGroup, Interfaces\ConfigOption};

#[Service]
readonly class ExplicitStoreNames implements ConfigOption
{
    public function __construct(
        private EntityGeneratorGroup $group,
    )
    {
    }

    public function group(): ConfigGroup
    {
        return $this->group;
    }

    public function name(): string
    {
        return 'explicit-store-names';
    }

    public function description(): string
    {
        return 'Whether to add the store name to the generated #[Entity] attribute (eg. #[Entity(store: \'invoices\')])';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): true
    {
        return true;
    }
}
