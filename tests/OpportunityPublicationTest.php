<?php

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\ClassMetadata;
use MapasCulturais\App;
use MapasCulturais\Entities\ProjectOpportunity;
use PHPUnit\Framework\TestCase;

class OpportunityPublicationTest extends TestCase
{
    private $instances;
    private $previousInstances;
    private $app;

    protected function setUp(): void
    {
        $this->instances = new ReflectionProperty(App::class, '_singletonInstances');
        $this->instances->setAccessible(true);
        $this->previousInstances = $this->instances->getValue();
        $this->app = $this->getMockBuilder(App::class)->disableOriginalConstructor()
            ->setMethods(['__get', 'applyHookBoundTo', 'hook'])->getMock();
        $em = $this->createMock(EntityManager::class);
        $em->method('getClassMetadata')->willReturn(new ClassMetadata(ProjectOpportunity::class));
        $this->app->method('__get')->with('em')->willReturn($em);
        $this->instances->setValue(null, [App::class => $this->app]);
    }

    protected function tearDown(): void
    {
        $this->instances->setValue(null, $this->previousInstances);
    }

    private function opportunity()
    {
        return $this->getMockBuilder(ProjectOpportunity::class)->disableOriginalConstructor()
            ->setMethods(['checkPermission', 'save', 'makeFilesPublic', 'makeFilesPrivate', 'enqueueToPCacheRecreation'])->getMock();
    }

    private function value($opportunity, $name)
    {
        $property = new ReflectionProperty(ProjectOpportunity::class, $name);
        $property->setAccessible(true);
        return $property->getValue($opportunity);
    }

    public function testCreationEndpointIgnoresPublishedStatusFromRequest(): void
    {
        $opportunity = $this->getMockBuilder(ProjectOpportunity::class)->disableOriginalConstructor()
            ->setMethods(['__get', 'enqueueToPCacheRecreation'])->getMock();
        $opportunity->method('__get')->willReturn([]);
        $controller = $this->getMockBuilder(\MapasCulturais\Controllers\Opportunity::class)
            ->disableOriginalConstructor()
            ->setMethods(['requireAuthentication', 'getRequestedEntity', 'getPostData', '_finishRequest'])->getMock();
        $request = new ReflectionProperty($controller, 'data');
        $request->setAccessible(true);
        $request->setValue($controller, ['objectType' => 'project']);
        $controller->method('getPostData')->willReturn(['status' => 1]);
        $controller->method('getRequestedEntity')->willReturn($opportunity);
        $controller->expects($this->once())->method('_finishRequest')->with($opportunity, true);
        $controller->POST_index();
        $this->assertSame(0, $this->value($opportunity, 'status'));
        $this->assertNull($this->value($opportunity, 'publicationTimestamp'));
    }

    public function testNewOpportunityIsDraftWithoutPublicationDate(): void
    {
        $opportunity = $this->opportunity();
        $this->assertSame(0, $this->value($opportunity, 'status'));
        $this->assertNull($this->value($opportunity, 'publicationTimestamp'));
        $opportunity->setStatus(0);
        $this->assertNull($this->value($opportunity, 'publicationTimestamp'));
    }

    public function testPublishingSavesStatusAndPublicationDateTogether(): void
    {
        $opportunity = $this->opportunity();
        $before = new DateTime();
        $opportunity->expects($this->once())->method('save')->with(true)->willReturnCallback(function () use ($opportunity, $before) {
            $this->assertSame(1, $this->value($opportunity, 'status'));
            $this->assertGreaterThanOrEqual($before, $this->value($opportunity, 'publicationTimestamp'));
            $this->assertLessThanOrEqual(new DateTime(), $this->value($opportunity, 'publicationTimestamp'));
        });
        $opportunity->publish(true);
    }

    public function testRepublishingPreservesFirstPublicationDate(): void
    {
        $opportunity = $this->opportunity();
        $opportunity->publish();
        $first = $this->value($opportunity, 'publicationTimestamp');
        $opportunity->unpublish();
        $opportunity->publish();
        $this->assertSame($first, $this->value($opportunity, 'publicationTimestamp'));
    }

    public function testDeniedPublicationDoesNotSetDateOrSave(): void
    {
        $opportunity = $this->opportunity();
        $opportunity->method('checkPermission')->willThrowException(new RuntimeException('Denied'));
        $opportunity->expects($this->never())->method('save');
        try {
            $opportunity->publish(true);
            $this->fail('Publication should have been denied.');
        } catch (RuntimeException $e) {
            $this->assertSame(0, $this->value($opportunity, 'status'));
            $this->assertNull($this->value($opportunity, 'publicationTimestamp'));
        }
    }

    public function testPhaseStatusHookDoesNotStampAnUnpublishedPhase(): void
    {
        $opportunity = $this->opportunity();
        $this->app->method('applyHookBoundTo')->willReturnCallback(function ($entity, $name, $arguments = null) {
            if (substr($name, -12) === 'setStatus(1)') {
                $arguments[0] = -1;
            }
        });
        $opportunity->publish();
        $this->assertSame(-1, $this->value($opportunity, 'status'));
        $this->assertNull($this->value($opportunity, 'publicationTimestamp'));
    }

    public function testPublicationDateCannotBeSuppliedByTheForm(): void
    {
        $opportunity = $this->opportunity();
        $opportunity->setPublicationTimestamp(new DateTime('2000-01-01'));
        $this->assertNull($this->value($opportunity, 'publicationTimestamp'));
    }
}
