<?php

namespace Tbn\QueryBuilderRepositoryGeneratorBundle\Tests\Service;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Nyholm\BundleTest\TestKernel;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\HttpKernel\KernelInterface;
use Tbn\QueryBuilderRepositoryGeneratorBundle\Generator\RepositoryGenerator;
use Tbn\QueryBuilderRepositoryGeneratorBundle\QueryBuilderRepositoryGeneratorBundle;

class RepositoryGeneratorTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        /**
         * @var TestKernel $kernel
         */
        $kernel = parent::createKernel($options);
        $kernel->addTestBundle(DoctrineBundle::class);
        $kernel->addTestBundle(MakerBundle::class);
        $kernel->addTestBundle(TwigBundle::class);
        $kernel->addTestBundle(QueryBuilderRepositoryGeneratorBundle::class);
        $kernel->handleOptions($options);
        $kernel->addTestConfig(__DIR__.'/../config.yml');

        return $kernel;
    }

    /**
     * findOne() is only generated for an entity that has an `id` field. Without
     * one, the generated class must not claim QueryBuilderGeneratedInterface,
     * which requires findOne(): PHP refuses to load a non-abstract class that
     * leaves an interface method unimplemented.
     *
     * ⚠️ Declared BEFORE testGenerateFiles() on purpose: this run generates with
     * `use_interfaces`, and rewrites the tracked MyClassRepositoryBase.php. The
     * next test regenerates it without, which leaves the working tree clean.
     */
    public function testAnEntityWithoutIdDoesNotClaimTheFindOneInterface(): void
    {
        self::bootKernel(['config' => static function (TestKernel $kernel): void {
            $kernel->addTestConfig(__DIR__.'/../config-interfaces.yml');
        }]);

        /** @var RepositoryGenerator */
        $service = self::getContainer()->get('tbn_qbrg.generator.repository_generator');
        $service->generateFiles();

        $withId = \file_get_contents(__DIR__.'/../Repository/MyClassRepositoryBase.php');
        $this->assertStringContainsString('implements FilterByInterface, FilterInInterface, QueryBuilderGeneratedInterface', $withId);
        $this->assertStringContainsString('function findOne(', $withId);

        $withoutId = \file_get_contents(__DIR__.'/../Repository/CompositeKeyClassRepositoryBase.php');
        $this->assertStringContainsString('implements FilterByInterface, FilterInInterface', $withoutId);
        $this->assertStringNotContainsString('QueryBuilderGeneratedInterface', $withoutId);
        $this->assertStringNotContainsString('function findOne(', $withoutId);

        // The class loads: every interface it names is fully implemented.
        require_once __DIR__.'/../Repository/CompositeKeyClassRepositoryBase.php';
        $this->assertTrue(class_exists(\Tbn\QueryBuilderRepositoryGeneratorBundle\Tests\Repository\CompositeKeyClassRepositoryBase::class));
    }

    public function testGenerateFiles(): void
    {
        self::bootKernel();

        $container = self::getContainer();

        $this->assertTrue($container->has('tbn_qbrg.generator.repository_generator'));

        /** @var RepositoryGenerator */
        $service = $container->get('tbn_qbrg.generator.repository_generator');
        $service->generateFiles();

        $content = \file_get_contents(__DIR__.'/../Repository/MyClassRepositoryBase.php');

        // keep for dev update
        // \file_put_contents(__DIR__.'/ExpectedMyClassRepositoryBase.txt', $content);

        $expectedContent = \file_get_contents(__DIR__.'/ExpectedMyClassRepositoryBase.txt');

        $this->assertSame($expectedContent, $content);
    }
}
