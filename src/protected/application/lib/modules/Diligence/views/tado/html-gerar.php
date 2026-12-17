
<div>
    <section class="clearfix">
        <article class="main-content">
            <div>
                <p style="text-align: center">
                    <img src="<?= MODULES_PATH . 'Diligence/assets/img/logo_secult.jpg' ?>" width="128" alt="">
                </p>
            </div>
            <div>
                <p class="title-bold" style="text-align: center">
                    <label class="title-bold">
                        Termo de Aceitação Definitiva do Objeto (TADO)
                    </label>
                </p>
            </div>

            <div class="form-container">
                <p class="title-bold">
                   IDENTIFICAÇÃO
                </p>
                <table>
                    <tbody>
                        <tr>
                            <td class="title-bold">Nº DO TEC :</td>
                            <td> <?= $tado->number; ?></td>
                        </tr>
                        <tr>
                            <td class="title-bold">DATA :</td>
                            <td><?= Carbon::parse($tado->createTimestamp)->format('d/m/Y'); ?></td>
                        </tr>
                        <tr>
                            <td class="title-bold">PERÍODO DE VIGÊNCIA : </td>
                        </tr>
                        <tr>
                            <td class="title-bold">AGENTE CULTURAL : </td>
                            <td> <?= $reg->owner->name; ?></td>
                        </tr>
                        <tr>
                            <td class="title-bold">PROJETO : </td>
                            <td> <?= $reg->opportunity->ownerEntity->name; ?> </td>
                        </tr>
                        <tr>
                            <td class="title-bold">EDITAL : </td>
                            <td>
                                <?= $reg->opportunity->name; ?> 
                            </td>
                        </tr>
                        <tr>
                            <td class="title-bold">OBJETO : </td>
                            <td> 
                                <?= $app->view->regObject['tado']->object; ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div>
                    <p>
                        <br>
                    </p>
                    <?php $this->part('multi/tado-legal'); ?>
                    <div style="padding: 5px;">

                        <p>
                            <strong> - Conclusão - </strong>
                            <?= $app->view->regObject['tado']->conclusion; ?>
                        </p>
                    </div>
                    
                </div>
            </div>
                <table>
                    <tbody>
                        <tr>
                            <td class="title-bold"  style="text-align: center">RESPONSÁVEL PELA EMISSÃO - FISCAL</td>
                        </tr>
                    </tbody>
                </table>
                <table>
                    <tbody>
                        <tr>
                            <td class="title-bold" style="width: 40%">NOME : </td>
                            <td> <?= $app->view->regObject['tado']->agentSignature->name; ?> </td>
                        </tr>
                    </tbody>
                </table>
        </article>
    </section>
</div>
