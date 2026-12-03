<?php

namespace Tbn\QueryBuilderRepositoryGeneratorBundle\Tests\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Tbn\QueryBuilderRepositoryGeneratorBundle\Tests\Repository\CompositeKeyClassRepository;

/**
 * An entity with no `id` field: its key is made of two columns.
 */
#[ORM\Entity(repositoryClass: CompositeKeyClassRepository::class)]
class CompositeKeyClass
{
    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER)]
    private int $leftKey;

    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER)]
    private int $rightKey;
}
