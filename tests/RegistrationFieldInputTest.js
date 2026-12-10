'use strict';

const assert = require('assert').strict;
const fs = require('fs');
const vm = require('vm');

const providers = {};
const moduleStub = {
    config() {},
    factory() {},
    filter() {},
    controller(name, provider) { providers[name] = provider[provider.length - 1]; },
    directive(name, provider) { providers[name] = provider(); }
};
const jquery = () => {
    const chain = new Proxy({}, {
        get(target, name) {
            if (name === 'data') return () => undefined;
            return () => chain;
        }
    });
    return chain;
};
const field = { fieldName: 'field_1', fieldType: 'agent-owner-field', config: { entityField: 'cpf' } };
const context = {
    angular: { module: () => moduleStub, toJson: JSON.stringify },
    MapasCulturais: {
        registration: { id: 1, field_1: '529.982.247-25' },
        entity: { registrationFileConfigurations: [], registrationCategories: [], registrationFiles: {} },
        isEditable: true,
        registrationAutosaveTimeout: 1000,
        EntitiesDescription: { agent: { cpf: { type: 'text' } } },
        labels: { registration: {} },
        gettext: { moduleOpportunity: {} }
    },
    $: jquery,
    jQuery: jquery,
    setInterval() {},
    document: {}
};
vm.runInNewContext(fs.readFileSync('src/protected/application/themes/BaseV1/assets/js/ng.entity.module.opportunity.js', 'utf8'), context);

function setup() {
    context.MapasCulturais.registration.field_1 = '529.982.247-25';
    const listeners = {};
    const watchers = [];
    const calls = [];
    const scope = {
        $root: {},
        $on(name, callback) { listeners[name] = callback; },
        $broadcast(name) { if (listeners[name]) listeners[name](); },
        $watch(name, callback) { watchers.push(callback); },
        $apply(callback) {
            callback();
            watchers.forEach(watch => watch(scope.entity.field_1));
        }
    };
    const timeout = () => 1;
    timeout.cancel = () => {};
    const registrationService = {
        getFields: () => [field],
        getBonusFields: () => [],
        getSelectedCategory: () => ({ then() {} }),
        updateFields(data) {
            calls.push(JSON.parse(JSON.stringify(data)));
            const request = { success() { return request; }, error() { return request; } };
            return request;
        }
    };
    function UrlService() { this.create = () => '/registration'; }
    providers.RegistrationFieldsController(scope, {}, () => {}, timeout, {}, registrationService, {}, {}, {}, UrlService);
    scope.saveField(field, ''); // Reprodução: conteúdo pendente antigo, após limpar o CPF.
    let visibleValue = '';
    let removed = false;
    const inputEvents = {};
    const element = {
        val: () => visibleValue,
        on(names, callback) { names.split(' ').forEach(name => { inputEvents[name] = callback; }); },
        off(namespace) { removed = namespace === '.registrationFieldInput'; }
    };
    const ngModel = {
        $viewValue: '',
        $modelValue: '',
        $setViewValue(value) { this.$viewValue = value; },
        $commitViewValue() {
            this.$modelValue = this.$viewValue;
            scope.entity.field_1 = this.$modelValue;
        }
    };
    providers.registrationFieldInput.link(scope, element, {}, ngModel);
    return {
        scope, calls, ngModel, inputEvents, listeners,
        setVisible(value) { visibleValue = value; },
        wasRemoved: () => removed
    };
}

const tests = [
    ['saving commits the visible CPF when the pending payload is still empty', () => {
        const app = setup();
        app.setVisible('111.444.777-35');
        app.scope.saveRegistration();
        assert.equal(app.calls[0].field_1, '111.444.777-35');
        assert.equal(app.ngModel.$modelValue, '111.444.777-35');
    }],
    ['clearing and replacing the CPF sends the latest visible value', () => {
        const app = setup();
        for (const value of ['111.444.777-35', '', '529.982.247-25']) {
            app.setVisible(value);
            app.scope.saveRegistration();
            assert.equal(app.calls[app.calls.length - 1].field_1, value);
        }
    }],
    ['blur synchronizes changes made without an input event', () => {
        const app = setup();
        app.setVisible('111.444.777-35');
        app.inputEvents['blur.registrationFieldInput']();
        assert.equal(app.scope.entity.field_1, '111.444.777-35');
        assert.equal(app.scope.data.editableEntity.field_1, '111.444.777-35');
    }],
    ['a deferred Angular view is committed even when its visible value is unchanged', () => {
        const app = setup();
        app.setVisible('111.444.777-35');
        app.ngModel.$viewValue = '111.444.777-35';
        app.scope.$root.$$phase = '$digest';
        app.scope.saveRegistration();
        assert.equal(app.calls[0].field_1, '111.444.777-35');
    }],
    ['destroy removes input listeners', () => {
        const app = setup();
        app.listeners.$destroy();
        assert.equal(app.wasRemoved(), true);
    }]
];
for (const [name, test] of tests) {
    test();
    console.log('PASS ' + name);
}
