<?php

use MapasCulturais\App;
use MapasCulturais\Definitions\Metadata;
use MapasCulturais\Entities\Agent;
use MapasCulturais\Entities\Registration;
use PHPUnit\Framework\TestCase;
use RegistrationFieldTypes\Module;

require_once __DIR__ . '/../src/protected/application/functions.php';
require_once __DIR__ . '/../src/protected/application/lib/modules/RegistrationFieldTypes/Module.php';

class RegistrationAgentFieldsTest extends TestCase
{
    private $instances;
    private $previousInstances;
    private $module;
    private $afterRegistrationSave;
    private $agent;
    private $values;

    protected function setUp(): void
    {
        $this->instances = new ReflectionProperty(App::class, '_singletonInstances');
        $this->instances->setAccessible(true);
        $this->previousInstances = $this->instances->getValue();
        $app = $this->getMockBuilder(App::class)->disableOriginalConstructor()
            ->setMethods(['__get', 'hook', 'applyHookBoundTo'])->getMock();
        $view = new class {
            public $jsObject = [];
            public function enqueueStyle(...$args) {}
            public function enqueueScript(...$args) {}
            public function includeIbgeJS() {}
        };
        $app->method('__get')->willReturnMap([['view', $view]]);
        $app->method('hook')->willReturnCallback(function ($name, $callback) {
            if ($name === 'entity(Registration).save:finish') {
                $this->afterRegistrationSave = $callback;
            }
        });
        $this->instances->setValue(null, [App::class => $app]);
        $this->module = (new ReflectionClass(Module::class))->newInstanceWithoutConstructor();
        $this->module->_init();

        $this->values = ['documento' => '529.982.247-25'];
        $this->agent = $this->getMockBuilder(Agent::class)->disableOriginalConstructor()
            ->setMethods(['__set', '__get', '__toString', 'save'])->getMock();
        $this->agent->method('__toString')->willReturn('MapasCulturais\\Entities\\Agent:1');
        $this->agent->method('__get')->willReturnCallback(function ($name) {
            return $this->values[$name] ?? null;
        });
        $this->agent->method('__set')->willReturnCallback(function ($name, $value) {
            $this->values[$name] = $value;
        });
    }

    protected function tearDown(): void
    {
        $this->instances->setValue(null, $this->previousInstances);
    }

    private function metadata(string $field): Metadata
    {
        return new Metadata('field_1', [
            'label' => 'Campo do agente',
            'registrationFieldConfiguration' => (object) [
                'id' => 1,
                'config' => ['entityField' => $field],
            ],
        ]);
    }

    public function testChangedCpfIsSavedOnlyAfterRegistrationWithFlush(): void
    {
        $saved = false;
        $this->agent->expects($this->once())->method('save')->with(true)
            ->willReturnCallback(function () use (&$saved) {
                $this->assertSame('111.444.777-35', $this->values['documento']);
                $saved = true;
            });

        $registration = $this->getMockBuilder(Registration::class)->disableOriginalConstructor()
            ->setMethods(['__get'])->getMock();
        $registration->method('__get')->with('owner')->willReturn($this->agent);
        $definitions = array_column($this->module->getRegistrationFieldTypesDefinitions(), null, 'slug');
        $serialize = $definitions['agent-owner-field']['serialize'];
        $serialized = $serialize('111.444.777-35', $registration, $this->metadata('documento'));

        $this->assertSame('111.444.777-35', json_decode($serialized));
        $this->assertFalse($saved);
        ($this->afterRegistrationSave)();
        $this->assertTrue($saved);
    }

    /** @dataProvider emptyValues */
    public function testEmptyFieldPreservesCpfAndDoesNotScheduleAgentSave($value): void
    {
        $this->agent->expects($this->never())->method('save');
        $this->module->saveToEntity($this->agent, $value, null, $this->metadata('documento'));
        ($this->afterRegistrationSave)();

        $this->assertSame('529.982.247-25', $this->values['documento']);
        $this->assertArrayNotHasKey('changedByRegistration', $this->values);
    }

    public function emptyValues(): array
    {
        return [[null], [''], ['   '], ["\t\n"], [[]]];
    }

    /** @dataProvider falsyValues */
    public function testZeroAndFalseAreSaved($value): void
    {
        $this->agent->expects($this->once())->method('save')->with(true);
        $this->module->saveToEntity($this->agent, $value, null, $this->metadata('numero'));
        ($this->afterRegistrationSave)();

        $this->assertSame($value, $this->values['numero']);
    }

    public function falsyValues(): array
    {
        return [[0], ['0'], [false]];
    }

    public function testEmptySubmissionDoesNotDiscardAPreviousChange(): void
    {
        $this->agent->expects($this->once())->method('save')->with(true);
        $this->module->saveToEntity($this->agent, '111.444.777-35', null, $this->metadata('documento'));
        $this->module->saveToEntity($this->agent, '', null, $this->metadata('documento'));
        ($this->afterRegistrationSave)();

        $this->assertSame('111.444.777-35', $this->values['documento']);
    }

    public function testPartialAddressPreservesEmptyAndMissingAgentFields(): void
    {
        $this->values['En_CEP'] = '60000-000';
        $this->values['En_Num'] = '123';
        $this->values['En_Pais'] = 'Brasil';
        $this->values['En_Municipio'] = 'Fortaleza';
        $this->agent->expects($this->once())->method('save')->with(true);

        $this->module->saveToEntity($this->agent, [
            'En_CEP' => '',
            'En_Pais' => '  ',
            'En_Municipio' => 'Sobral',
            'publicLocation' => false,
        ], null, $this->metadata('@location'));
        ($this->afterRegistrationSave)();

        $this->assertSame('60000-000', $this->values['En_CEP']);
        $this->assertSame('123', $this->values['En_Num']);
        $this->assertSame('Brasil', $this->values['En_Pais']);
        $this->assertSame('Sobral', $this->values['En_Municipio']);
        $this->assertFalse($this->values['publicLocation']);
    }
}
