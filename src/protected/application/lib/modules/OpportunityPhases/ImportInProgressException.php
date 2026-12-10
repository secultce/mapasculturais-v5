<?php
namespace OpportunityPhases;

use MapasCulturais\i;

class ImportInProgressException extends \Exception {
    function __construct() {
        parent::__construct(i::__('Já existe uma importação de inscrições em andamento para esta fase. Aguarde a conclusão e recarregue a página.'));
    }
}
