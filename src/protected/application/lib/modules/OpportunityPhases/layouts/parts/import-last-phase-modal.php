<?php
use MapasCulturais\i;

/**
 * Carrega o modal de progresso da importação (assets/js/import-last-phase-modal.js).
 *
 * @var \MapasCulturais\Themes\BaseV1\Theme $this
 * @var \MapasCulturais\App $app
 * @var \MapasCulturais\Entities\Opportunity $entity
 */

$this->enqueueScript('app', 'sweetalert2', 'js/sweetalert2.all.min.js');
$this->enqueueScript('app', 'import-last-phase-modal', 'js/import-last-phase-modal.js', ['sweetalert2']);

$this->jsObject['importLastPhase'] = [
    'progressUrl' => $app->createUrl('opportunity', 'importLastPhaseRegistrationsProgress', [$entity->id]),
];

$this->localizeScript('importLastPhase', [
    'title' => i::__('Importando inscrições'),
    'starting' => i::__('Iniciando a importação...'),
    'alreadyRunning' => i::__('Já existe uma importação em andamento para esta fase. Acompanhe o progresso abaixo.'),
    'connectionLost' => i::__('A conexão com o servidor expirou, mas a importação continua. Acompanhe o progresso abaixo.'),
    'hint' => i::__('Aguarde a conclusão nesta página. Se ela for fechada, a importação continua no servidor e o progresso volta a ser exibido ao reabrir.'),
    'count' => i::__('%1 de %2 inscrições importadas'),
    'doneTitle' => i::__('Importação concluída'),
    'imported' => i::__('%1 inscrições importadas.'),
    'partialTitle' => i::__('Importação interrompida'),
    'partial' => i::__('%1 de %2 inscrições foram importadas. Clique novamente em importar para concluir as restantes.'),
    'nothingTitle' => i::__('Nada para importar'),
    'allImported' => i::__('Todas as %1 inscrições aprovadas da fase anterior já foram importadas para esta fase.'),
    'noneApproved' => i::__('Não há inscrições aprovadas na fase anterior.'),
    'progressErrorTitle' => i::__('Não foi possível acompanhar a importação'),
    'sessionLost' => i::__('Sua sessão expirou ou você não tem mais permissão para esta fase. Recarregue a página e entre novamente; a importação continua no servidor.'),
    'progressUnavailable' => i::__('O servidor não está respondendo. A importação pode continuar em andamento; tente acompanhar novamente em instantes.'),
    'resuming' => i::__('Retomando o acompanhamento...'),
    'retry' => i::__('Tentar novamente'),
    'reload' => i::__('Recarregar página'),
    'close' => i::__('Fechar'),
    'errorTitle' => i::__('Não foi possível importar'),
    'unexpected' => i::__('Houve um erro inesperado.'),
]);
