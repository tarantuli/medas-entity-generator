<?php

declare(strict_types=1);

namespace Medas\EntityGenerator;

use Medas\Core\Attributes\{PreferredDefault, Service};

#[Service]
readonly class EntityClassGenerator
{
    private const string PHP_UUID_TEMPLATE
        = <<<'PHP'
<?php

declare(strict_types=1);

namespace {{namespace}};

use Medas\Core\Interfaces\{Uuid, HasId};
use Medas\EntityManager\Attributes\{Entity, Id};
use Medas\EntityManager\Traits\Timestamps;

#[Entity{{entityArguments}}]
class {{shortClassName}} implements HasId
{
    use Timestamps;

    #[Id]
    public Uuid $id;

    public function id(): Uuid
    {
        return $this->id;
    }
}

PHP;

    private const string PHP_INT_TEMPLATE
        = <<<'PHP'
<?php

declare(strict_types=1);

namespace {{namespace}};

use Medas\Core\Interfaces\HasId;
use Medas\EntityManager\Attributes\{Entity, Id};
use Medas\EntityManager\Traits\Timestamps;

#[Entity{{entityArguments}}]
class {{shortClassName}} implements HasId
{
    use Timestamps;

    #[Id]
    public int $id;

    public function id(): int
    {
        return $this->id;
    }
}

PHP;

    public function __construct(
        private ClassNameNormalizer          $classNameNormalizer,

        #[PreferredDefault(NameConverters\SnakeCaseNames::class)]
        private NameConverters\NameConverter $storeNameConverter,
    )
    {
    }

    public function generate(
        string $className,
        bool   $useUuid = true,
        bool   $useSoftDeletes = false,
        bool   $explicitStoreName = true,
    ): string
    {
        $className = $this->classNameNormalizer->normalize($className);
        [$namespace, $shortClassName] = $this->splitClassName($className);

        $entityArguments = $explicitStoreName
            ? "(store: '" . $this->storeNameConverter->convert($shortClassName) . "')"
            : '';

        $replacements = [
            '{{namespace}}' => $namespace,
            '{{shortClassName}}' => $shortClassName,
            '{{entityArguments}}' => $entityArguments,
        ];

        $code = str_replace(
            array_keys($replacements),
            array_values($replacements),
            $useUuid ? self::PHP_UUID_TEMPLATE : self::PHP_INT_TEMPLATE
        );

        if ($useSoftDeletes) {
            $code = str_replace(
                [
                    'use Medas\EntityManager\Attributes\{Entity, Id};',
                    'implements HasId',
                    'use Timestamps;',
                ],
                [
                    'use Medas\EntityManager\{Attributes\Entity, Attributes\Id, Interfaces\HasSoftDeletes, Traits\SoftDeletes};',
                    'implements HasId, HasSoftDeletes',
                    "use Timestamps;\n    use SoftDeletes;",
                ],
                $code,
            );
        }

        return $code;
    }

    private function splitClassName(string $className): array
    {
        $pos = strrpos($className, '\\');

        if ($pos === false) {
            throw new Exceptions\ClassHasNoNamespace($className);
        }

        return [
            substr($className, 0, $pos),
            substr($className, $pos + 1),
        ];
    }
}
