<?php
use MapasCulturais\i;

/**
 * Os botões chamam importRegistrationsAction(this) com a URL da importação em data-href.
 *
 * @var \MapasCulturais\App $app
 * @var \MapasCulturais\Entities\Opportunity $entity
 */

$import_texts = [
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
];
?>

<script>
(function () {
    const progressUrl = <?= json_encode($app->createUrl('opportunity', 'importLastPhaseRegistrationsProgress', [$entity->id])) ?>;
    const texts = <?= json_encode($import_texts) ?>;
    const POLL_INTERVAL = 2000;

    let active = false;
    let following = false; // a requisição terminou sem resultado: acompanha o progresso até o lock ser liberado
    let pollTimer = null;
    let importPending = false; // a requisição de importação desta página ainda não respondeu

    const format = (text, ...values) => values.reduce((result, value, index) => result.replace('%' + (index + 1), value), text);

    function beforeUnload(event) {
        event.preventDefault();
        event.returnValue = '';
        return '';
    }

    const GATEWAY_ERRORS = [502, 503, 504];

    function getJson(url) {
        // sem o X-Requested-With o backend responde com redirect em vez de JSON
        return fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(response => response.json().then(
                data => ({ ok: response.ok, status: response.status, data }),
                () => ({ ok: false, status: response.status, data: null })
            ));
    }

    function modalElement(selector) {
        const container = Swal.getHtmlContainer();
        return container ? container.querySelector(selector) : null;
    }

    function setStatus(text) {
        const status = modalElement('.import-progress-status');
        if (status) status.textContent = text;
    }

    function openProgressModal(status) {
        Swal.fire({
            title: texts.title,
            html: '<p class="import-progress-status"></p>' +
                '<div style="background:#e9ecef;border-radius:4px;height:14px;overflow:hidden;margin:12px 0 6px">' +
                    '<div class="import-progress-bar" style="background:#22a638;height:100%;width:0;transition:width .4s ease"></div>' +
                '</div>' +
                '<p class="import-progress-count" style="font-weight:bold"></p>' +
                '<p class="import-progress-hint" style="font-size:.85em;opacity:.75"></p>',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
                setStatus(status);
                modalElement('.import-progress-hint').textContent = texts.hint;
            },
        });
    }

    function renderProgress(progress) {
        const percent = progress.total ? Math.min(100, Math.round(progress.imported * 100 / progress.total)) : 0;
        const bar = modalElement('.import-progress-bar');
        const count = modalElement('.import-progress-count');
        if (bar) bar.style.width = percent + '%';
        if (count) count.textContent = format(texts.count, progress.imported, progress.total) + ' (' + percent + '%)';
    }

    function finish(icon, title, text) {
        active = false;
        following = false;
        clearTimeout(pollTimer);
        window.removeEventListener('beforeunload', beforeUnload);
        return Swal.fire({ icon, title, text, allowOutsideClick: false }).then(() => {
            if (icon !== 'error') window.location.reload();
        });
    }

    function finishFromProgress(progress) {
        if (progress.imported >= progress.total) {
            return finish('success', texts.doneTitle, format(texts.count, progress.imported, progress.total) + '.');
        }
        return finish('warning', texts.partialTitle, format(texts.partial, progress.imported, progress.total));
    }

    const AUTH_ERRORS = [401, 403];
    const MAX_POLL_FAILURES = 5;
    let pollFailures = 0;

    function poll() {
        getJson(progressUrl)
            .then(({ ok, status, data }) => {
                if (!active) return;
                if (ok && data) {
                    pollFailures = 0;
                    renderProgress(data);
                    if (following && !data.running) return finishFromProgress(data);
                    return schedulePoll();
                }
                if (AUTH_ERRORS.includes(status)) return stopFollowing(texts.sessionLost, false);
                pollFailed();
            })
            .catch(() => { if (active) pollFailed(); });
    }

    function pollFailed() {
        pollFailures++;
        if (pollFailures >= MAX_POLL_FAILURES) return stopFollowing(texts.progressUnavailable, true);
        schedulePoll();
    }

    // a importação pode continuar no servidor: oferece recarregar (sessão/permissão) ou tentar de novo
    function stopFollowing(text, canRetry) {
        active = false;
        following = false;
        clearTimeout(pollTimer);
        window.removeEventListener('beforeunload', beforeUnload);
        return Swal.fire({
            icon: 'error',
            title: texts.progressErrorTitle,
            text,
            showCancelButton: true,
            confirmButtonText: canRetry ? texts.retry : texts.reload,
            cancelButtonText: texts.close,
        }).then(result => {
            if (!result.isConfirmed) return;
            if (canRetry) {
                pollFailures = 0;
                start(texts.resuming, !importPending);
            } else {
                window.location.reload();
            }
        });
    }

    function schedulePoll() {
        clearTimeout(pollTimer);
        pollTimer = setTimeout(poll, POLL_INTERVAL);
    }

    function start(status, follow) {
        active = true;
        following = follow;
        window.addEventListener('beforeunload', beforeUnload);
        openProgressModal(status);
        poll();
    }

    let checking = false;

    window.importRegistrationsAction = function (button) {
        if (active || checking) return;
        checking = true;

        getJson(progressUrl)
            .then(({ ok, data }) => ok ? data : null, () => null)
            .then(progress => {
                checking = false;
                if (progress && progress.running) {
                    start(texts.alreadyRunning, true);
                    renderProgress(progress);
                } else if (progress && progress.total === 0) {
                    Swal.fire({ icon: 'info', title: texts.nothingTitle, text: texts.noneApproved });
                } else if (progress && progress.imported >= progress.total) {
                    Swal.fire({ icon: 'info', title: texts.nothingTitle, text: format(texts.allImported, progress.total) });
                } else {
                    runImport(button);
                }
            });
    };

    function runImport(button) {
        start(texts.starting, false);
        importPending = true;

        getJson(button.dataset.href)
            .finally(() => { importPending = false; })
            .then(({ ok, status, data }) => {
                if (ok && data && !data.error) {
                    return finish('success', texts.doneTitle, format(texts.imported, data.imported));
                }
                if (status === 409) {
                    following = true;
                    setStatus(texts.alreadyRunning);
                    return;
                }
                if (GATEWAY_ERRORS.includes(status)) {
                    following = true;
                    setStatus(texts.connectionLost);
                    return;
                }
                return finish('error', texts.errorTitle, (data && data.data) || (texts.unexpected + ' (HTTP ' + status + ')'));
            })
            .catch(() => {
                following = true;
                setStatus(texts.connectionLost);
            });
    }

    // página aberta durante uma importação (ex.: após recarregar)
    getJson(progressUrl)
        .then(({ ok, data }) => {
            if (ok && data.running && !active) start(texts.alreadyRunning, true);
        })
        .catch(() => {});
})();
</script>
