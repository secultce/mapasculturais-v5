<?php

use Doctrine\Common\Cache\ArrayCache;
use MapasCulturais\App;
use MapasCulturais\Definitions\Metadata;
use MapasCulturais\Entities\Agent;
use PHPUnit\Framework\TestCase;

class AgentDocumentSynchronizationTest extends TestCase
{
    private $instances;
    private $previousInstances;
    private $app;
    private $definitions;
    private $values;

    protected function setUp(): void
    {
        $this->instances = new ReflectionProperty(App::class, '_singletonInstances');
        $this->instances->setAccessible(true);
        $this->previousInstances = $this->instances->getValue();
        $this->app = $this->getMockBuilder(App::class)->disableOriginalConstructor()
            ->setMethods(['__get', 'applyHookBoundTo'])->getMock();
        $this->app->method('__get')->willReturnMap([['rcache', new ArrayCache()]]);
        $this->instances->setValue(null, [App::class => $this->app]);

        // Carrega os serializadores reais, vinculados ao App como em produção.
        $load = function () {
            return require __DIR__ . '/../src/protected/application/conf/agent-types.php';
        };
        $config = $load->call($this->app);
        foreach (['cpf', 'cnpj', 'documento'] as $field) {
            $this->definitions[$field] = new Metadata($field, $config['metadata'][$field]);
        }
        $this->values = [];
    }

    protected function tearDown(): void
    {
        $this->instances->setValue(null, $this->previousInstances);
    }

    private function agent(int $type): Agent
    {
        $agent = $this->getMockBuilder(Agent::class)->disableOriginalConstructor()
            ->setMethods(['getRegisteredMetadata', 'getMetadata', 'setMetadata', 'getLockedFields', 'getType', '__toString'])
            ->getMock();
        $getterHook = new ReflectionProperty(Agent::class, '__enableMagicGetterHook');
        $getterHook->setAccessible(true);
        $getterHook->setValue($agent, false);
        $agent->method('getType')->willReturn((object) ['id' => $type]);
        $agent->method('getLockedFields')->willReturn([]);
        $agent->method('__toString')->willReturn('MapasCulturais\\Entities\\Agent:1');
        $agent->method('getRegisteredMetadata')->willReturnCallback(function ($field = null) {
            return $field === null ? $this->definitions : ($this->definitions[$field] ?? null);
        });
        $agent->method('getMetadata')->willReturnCallback(function ($field) {
            return $this->values[$field] ?? null;
        });
        $agent->method('setMetadata')->willReturnCallback(function ($field, $value) {
            $this->values[$field] = $value;
        });
        return $agent;
    }

    public function testRepeatedCpfChangesUpdateDocumentWithCearaDefinition(): void
    {
        // O tema Ceará redefine documento sem o serializador recíproco.
        $this->definitions['documento'] = new Metadata('documento', ['label' => 'CPF ou CNPJ']);
        $agent = $this->agent(1);

        foreach (['529.982.247-25', '111.444.777-35', '529.982.247-25'] as $cpf) {
            $agent->cpf = $cpf;
            $this->assertSame($cpf, $this->values['cpf']);
            $this->assertSame($cpf, $this->values['documento']);
        }
    }

    /** @dataProvider documentFields */
    public function testReciprocalSerializationSupportsRepeatedChangesWithoutRecursion(int $type, string $field, array $values): void
    {
        $agent = $this->agent($type);
        foreach ($values as $value) {
            $agent->$field = $value;
            $agent->documento = $values[0];
            $agent->$field = $value;

            $this->assertSame($value, $this->values[$field]);
            $this->assertSame($value, $this->values['documento']);
        }
    }

    public function documentFields(): array
    {
        return [
            [1, 'cpf', ['529.982.247-25', '111.444.777-35']],
            [2, 'cnpj', ['11.222.333/0001-81', '45.723.174/0001-10']],
        ];
    }
}
