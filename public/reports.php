<?php
require_once '../config/autoload.php';
Auth::check();

$reportService = new ReportService($pdo);
$userId = $_SESSION['user_id'];

$reasons = $reportService->getReasons();
$users = $pdo->query("SELECT id, nickname FROM users ORDER BY nickname ASC")->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="max-w-4xl mx-auto py-10 px-4">
    <h1 class="text-3xl font-bold text-white mb-6">Denunciar Jogador</h1>

    <div id="alert-success" class="hidden mb-4 p-4 rounded-lg bg-green-500/10 border border-green-500/30 text-green-200 text-sm font-semibold"></div>
    <div id="alert-error" class="hidden mb-4 p-4 rounded-lg bg-red-500/10 border border-red-500/30 text-red-200 text-sm font-semibold"></div>

    <div class="bg-surface-100/50 border border-white/5 rounded-2xl p-6 shadow-xl">
        <form id="report-form" class="space-y-4">
            <div>
                <label class="text-sm text-slate-300 font-semibold block mb-2">Jogador denunciado *</label>
                <select name="reported_player_id" id="reported_player_id" class="w-full bg-surface-50 border border-white/10 rounded-lg px-3 py-2 text-white">
                    <option value="">Selecione um jogador</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nickname']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-slate-500 mt-1">Ou digite manualmente:</p>
                <input type="text" name="reported_player_name" id="reported_player_name" class="w-full bg-surface-50 border border-white/10 rounded-lg px-3 py-2 text-white" placeholder="Nome do jogador">
            </div>

            <div>
                <label class="text-sm text-slate-300 font-semibold block mb-2">Motivo *</label>
                <select name="reason" id="reason" class="w-full bg-surface-50 border border-white/10 rounded-lg px-3 py-2 text-white">
                    <option value="">Selecione o motivo</option>
                    <?php foreach ($reasons as $r): ?>
                        <option value="<?= $r ?>"><?= $r ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="custom-reason-group" class="hidden">
                <label class="text-sm text-slate-300 font-semibold block mb-2">Outro (especifique)</label>
                <input type="text" name="custom_reason" id="custom_reason" class="w-full bg-surface-50 border border-white/10 rounded-lg px-3 py-2 text-white" placeholder="Descreva o motivo">
            </div>

            <div>
                <label class="text-sm text-slate-300 font-semibold block mb-2">Descrição *</label>
                <textarea name="description" id="description" rows="5" class="w-full bg-surface-50 border border-white/10 rounded-lg px-3 py-2 text-white" placeholder="Detalhe o que aconteceu (mínimo 20 caracteres)"></textarea>
            </div>

            <div class="flex items-center justify-end">
                <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-500 text-white font-bold rounded-lg transition">Enviar Denúncia</button>
            </div>
        </form>
    </div>
</div>

<script>
    const reasonSelect = document.getElementById('reason');
    const customGroup = document.getElementById('custom-reason-group');
    const alertSuccess = document.getElementById('alert-success');
    const alertError = document.getElementById('alert-error');

    reasonSelect.addEventListener('change', () => {
        if (reasonSelect.value === 'OUTRO') {
            customGroup.classList.remove('hidden');
        } else {
            customGroup.classList.add('hidden');
            document.getElementById('custom_reason').value = '';
        }
    });

    document.getElementById('report-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        alertSuccess.classList.add('hidden');
        alertError.classList.add('hidden');

        const form = new FormData(e.target);
        const reportedPlayerId = form.get('reported_player_id');
        let reportedPlayerName = form.get('reported_player_name').trim();
        const reason = form.get('reason');
        const customReason = form.get('custom_reason').trim();
        const description = form.get('description').trim();

        if (!reportedPlayerId && !reportedPlayerName) {
            showError('Informe o jogador denunciado (selecione ou digite o nome).');
            return;
        }
        if (!reason) {
            showError('Selecione o motivo da denúncia.');
            return;
        }
        if (reason === 'OUTRO' && customReason.length < 3) {
            showError('Descreva o motivo em "Outro".');
            return;
        }
        if (description.length < 20) {
            showError('Descrição muito curta (mínimo 20 caracteres).');
            return;
        }

        if (reportedPlayerId && !reportedPlayerName) {
            const opt = document.querySelector(`#reported_player_id option[value=\"${reportedPlayerId}\"]`);
            reportedPlayerName = opt ? opt.textContent : '';
        }

        try {
            const res = await fetch('report_api.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'create',
                    reported_player_id: reportedPlayerId,
                    reported_player_name: reportedPlayerName,
                    reason,
                    custom_reason: customReason,
                    description
                })
            });
            const data = await res.json();
            if (data.success) {
                showSuccess('Sua denúncia foi registrada e será analisada.');
                e.target.reset();
                customGroup.classList.add('hidden');
            } else {
                showError(data.error || 'Erro ao registrar denúncia.');
            }
        } catch (err) {
            showError('Erro ao registrar denúncia.');
        }
    });

    function showSuccess(msg) {
        alertSuccess.textContent = msg;
        alertSuccess.classList.remove('hidden');
    }
    function showError(msg) {
        alertError.textContent = msg;
        alertError.classList.remove('hidden');
    }
</script>

<?php include '../includes/footer.php'; ?>
