<?php
use MapasCulturais\i;

/**
 * @var \MapasCulturais\App $app
 * @var \MapasCulturais\Entities\Opportunity $entity
 */
?>
<button class="btn btn-primary alignright hltip" title="<?php i::esc_attr_e('Importar as novas inscrições selecionadas da última fase.') ?>" style="margin-left:1em;" data-href="<?= $app->createUrl('opportunity', 'importLastPhaseRegistrations', [$entity->id]) ?>" onclick="importRegistrationsAction(this)"><?php i::_e("Importar novas inscrições");?></button>

<?php $this->part('import-last-phase-modal', ['entity' => $entity]); ?>
