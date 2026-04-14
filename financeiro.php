<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
// Config DB
$servidor = "localhost";
$usuario = "root";
$senha = "";
$banco = "clinica_bruna";

$conn = new mysqli($servidor, $usuario, $senha, $banco);
if ($conn->connect_error) {
    die("Erro conexão: " . $conn->connect_error);
}
$conn->set_charset("utf8");

$mensagem = "";
$tipo_msg = "";

// AUTO-CRiar tabela financeiro
$table_check = $conn->query("SHOW TABLES LIKE 'financeiro'");
if ($table_check->num_rows == 0) {
    $sql_create = "CREATE TABLE financeiro (
        id INT AUTO_INCREMENT PRIMARY KEY,
        paciente_id INT NULL,
        procedimento VARCHAR(255) NOT NULL,
        valor DECIMAL(10,2) NOT NULL,
        data_proc DATE NOT NULL,
        pago TINYINT(1) DEFAULT 0,
        data_pagto DATE NULL,
        observacoes TEXT
    )";
    if ($conn->query($sql_create)) {
        $mensagem = "✅ Tabela financeiro criada!";
        $tipo_msg = "success";
    }
}

// PROCESSAR POST (com vars locais para bind_param)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $acao = $_POST['acao'] ?? '';
    
    if (in_array($acao, ['adicionar', 'editar'])) {
        $paciente_id = (int)($_POST['paciente_id'] ?? 0);
        $procedimento = trim($_POST['procedimento']);
        $valor = (float)($_POST['valor']);
        $data_proc = $_POST['data_proc'];
        $pago = isset($_POST['pago']) ? 1 : 0;
        $data_pagto = !empty($_POST['data_pagto']) ? $_POST['data_pagto'] : null;
        $observacoes = trim($_POST['observacoes'] ?? '');
        $id = (int)($_POST['id'] ?? 0);

        // Validações
        if (empty($procedimento) || $valor <= 0 || empty($data_proc)) {
            $mensagem = "❌ Preencha todos campos obrigatórios";
            $tipo_msg = "error";
        } else {
            if ($acao == 'adicionar') {
                $stmt = $conn->prepare("INSERT INTO financeiro (paciente_id, procedimento, valor, data_proc, pago, data_pagto, observacoes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("isddsss", $paciente_id, $procedimento, $valor, $data_proc, $pago, $data_pagto, $observacoes);
            } else {
                $stmt = $conn->prepare("UPDATE financeiro SET paciente_id=?, procedimento=?, valor=?, data_proc=?, pago=?, data_pagto=?, observacoes=? WHERE id=?");
                $stmt->bind_param("isddsssi", $paciente_id, $procedimento, $valor, $data_proc, $pago, $data_pagto, $observacoes, $id);
            }
            
            if ($stmt->execute()) {
                $mensagem = "✅ " . ucfirst($acao) . " com sucesso!";
                $tipo_msg = "success";
            } else {
                $mensagem = "❌ Erro: " . $stmt->error;
                $tipo_msg = "error";
            }
            $stmt->close();
        }
    }

    if ($acao == 'deletar') {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("DELETE FROM financeiro WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $mensagem = "🗑️ Deletado!";
        $tipo_msg = "success";
        $stmt->close();
    }

    if ($acao == 'marcar_pago') {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("UPDATE financeiro SET pago=1, data_pagto=CURDATE() WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $mensagem = "💳 Pago!";
        $tipo_msg = "success";
        $stmt->close();
    }
}

// STATS MÊS ATUAL
$mes_atual = date('Y-m');
$stmt_stats = $conn->prepare("SELECT 
    COALESCE(SUM(valor), 0) as faturado, 
    COUNT(*) as total, 
    SUM(CASE WHEN pago=0 THEN 1 ELSE 0 END) as pendentes 
    FROM financeiro WHERE data_proc LIKE ?");
$mes_param = $mes_atual . "%";
$stmt_stats->bind_param("s", $mes_param);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();
$stmt_stats->close();

$faturado = $stats['faturado'] ?? 0;
$pendentes = $stats['pendentes'] ?? 0;
$total_proc = $stats['total'] ?? 0;

// PACIENTES LIST
$pacientes_list = $conn->query("SELECT id, nome FROM pacientes ORDER BY nome");

// LISTA PROCEDIMENTOS - FIX SEM DYNAMIC BIND
$paciente_filtro = (int)($_GET['paciente'] ?? 0);
if ($paciente_filtro > 0) {
    $sql_list = "SELECT f.*, CONCAT(p.nome, ' (', p.cpf, ')') as paciente_nome 
                 FROM financeiro f LEFT JOIN pacientes p ON f.paciente_id = p.id 
                 WHERE f.paciente_id = ? ORDER BY f.data_proc DESC";
    $stmt_list = $conn->prepare($sql_list);
    $stmt_list->bind_param("i", $paciente_filtro);
    $stmt_list->execute();
    $resultado = $stmt_list->get_result();
} else {
    $sql_list = "SELECT f.*, CONCAT(p.nome, ' (', p.cpf, ')') as paciente_nome 
                 FROM financeiro f LEFT JOIN pacientes p ON f.paciente_id = p.id 
                 ORDER BY f.data_proc DESC";
    $resultado = $conn->query($sql_list);
}

// EDIT DATA
$item_edit = null;
$edit_id = (int)($_GET['edit'] ?? 0);
if ($edit_id > 0) {
    $stmt_edit = $conn->prepare("SELECT * FROM financeiro WHERE id = ?");
    $stmt_edit->bind_param("i", $edit_id);
    $stmt_edit->execute();
    $item_edit_result = $stmt_edit->get_result();
    $item_edit = $item_edit_result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💰 Financeiro | Dra. Bruna</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .alert{ padding:15px;margin-bottom:20px;border-radius:8px;font-weight:500; }
        .alert.success{ background:#d4edda;color:#155724;border-left:4px solid #28a745; }
        .alert.error{ background:#f8d7da;color:#721c24;border-left:4px solid #dc3545; }
        .finance-stats{ display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:20px;margin-bottom:30px; }
        .stat-card{ background:white;padding:30px;border-radius:16px;text-align:center;border:1px solid #e2e8f0;box-shadow:0 4px 20px rgba(0,0,0,0.05); }
        .stat-value{ font-size:2.5rem;font-weight:700;margin:10px 0; }
        .faturado{ color:#10b981; }
        .pendentes{ color:#ef4444; }
        .total-proc{ color:#c5a059; }
        .filters{ display:flex;gap:15px;margin-bottom:20px;flex-wrap:wrap; }
        .form-grid{ display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;align-items:end;max-width:1200px; }
        table{ font-size:0.95rem; }
        .pago{ background:#d1fae5 !important;color:#059669; }
        .pendente{ background:#fee2e2 !important;color:#dc2626; }
        .btn{ padding:8px 14px;border-radius:6px;text-decoration:none;font-size:0.85rem;margin:0 4px 4px 0;display:inline-block; }
        .btn-salvar{ background:#c5a059;color:white; }
        .btn-edit{ background:#3b82f6;color:white; }
        .btn-delete{ background:#ef4444;color:white; }
        .btn-pagar{ background:#10b981;color:white;font-size:0.8rem;padding:6px 12px; }
        .form-group label{ display:block;margin-bottom:5px;font-weight:500;color:#374151; }
        .form-group input, .form-group select, .form-group textarea{ width:100%;padding:12px;border:1px solid #e2e8f0;border-radius:8px;box-sizing:border-box; }
        @media (max-width:768px){ .finance-stats{ grid-template-columns:1fr; } .filters{ flex-direction:column; } .form-grid{ grid-template-columns:1fr; } }
    </style>
</head>
<body>
<nav class="sidebar">
    <h2>Gestão Clínica</h2>
    <a href="index.php">📊 Dashboard</a>
    <a href="pacientes.html">👥 Pacientes</a>
    <a href="lista_pacientes.php">📋 Prontuários</a>
    <a href="estoque.php">💉 Estoque</a>
    <a href="financeiro.php" class="active">💰 Financeiro</a>
</nav>

<main class="main-content">
    <header>
        <h1>💰 Financeiro</h1>
        <p>Controle completo de procedimentos, faturamento e recebimentos.</p>
    </header>

    <?php if ($mensagem): ?>
    <div class="alert <?= $tipo_msg ?>">
        <?= $mensagem ?>
    </div>
    <?php endif; ?>

    <!-- DASHBOARD -->
    <div class="finance-stats">
        <div class="stat-card">
            <div class="stat-value faturado">R$ <?= number_format($faturado, 2, ',', '.') ?></div>
            <div>Faturado <?= date('m/Y') ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-value pendentes"><?= $pendentes ?></div>
            <div>⏳ Pendentes</div>
        </div>
        <div class="stat-card">
            <div class="stat-value total-proc"><?= $total_proc ?></div>
            <div>Procedimentos</div>
        </div>
    </div>

    <!-- FILTRO PACIENTE -->
    <section class="form-section">
        <h3>🔍 Filtro por Paciente</h3>
        <form method="GET" class="filters" style="align-items:center;">
            <select name="paciente">
                <option value="">👤 Todos Pacientes</option>
                <?php 
                $pacientes_list->data_seek(0);
                while ($p = $pacientes_list->fetch_assoc()): 
                ?>
 <?= ((int)($_GET['paciente'] ?? 0) == $p['id']) ? 'selected' : '' ?>
                    <?= htmlspecialchars($p['nome']) ?>
                </option>
                <?php endwhile; ?>
            </select>
            <button type="submit" class="btn btn-salvar">Filtrar</button>
            <?php if ($_GET['paciente']): ?>
            <a href="financeiro.php" class="btn" style="background:#6b7280;color:white;">Limpar</a>
            <?php endif; ?>
        </form>
    </section>

    <!-- FORM NOVO PROCEDIMENTO -->
    <section class="form-section">
        <h3><?= empty($item_edit) ? '➕ Novo Procedimento' : '✏️ Editar: ' . htmlspecialchars($item_edit['procedimento']) ?></h3>
        <form method="POST" class="form-grid">
            <input type="hidden" name="acao" value="<?= empty($item_edit) ? 'adicionar' : 'editar' ?>">
            <input type="hidden" name="id" value="<?= $edit_id ?>">
            
            <div class="form-group">
                <label>Paciente</label>
                <select name="paciente_id" required>
                    <option value="">Selecionar...</option>
                    <?php $pacientes_list->data_seek(0); while($p = $pacientes_list->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>" <?= ($item_edit['paciente_id'] ?? 0) == $p['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['nome']) ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Procedimento *</label>
                <input type="text" name="procedimento" value="<?= htmlspecialchars($item_edit['procedimento'] ?? '') ?>" required maxlength="255">
            </div>
            
            <div class="form-group">
                <label>Valor R$ *</label>
                <input type="number" name="valor" step="0.01" min="0.01" value="<?= $item_edit['valor'] ?? '' ?>" required>
            </div>
            
            <div class="form-group">
                <label>Data Procedimento *</label>
                <input type="date" name="data_proc" value="<?= $item_edit['data_proc'] ?? date('Y-m-d') ?>" required>
            </div>
            
            <div class="form-group" style="grid-column: span 2;">
                <label><input type="checkbox" name="pago" value="1" <?= ($item_edit['pago'] ?? 0) ? 'checked' : '' ?>> Pago</label>
                <input type="date" name="data_pagto" value="<?= $item_edit['data_pagto'] ?? '' ?>">
            </div>
            
            <div class="form-group" style="grid-column: span 2;">
                <label>Observações</label>
                <textarea name="observacoes" rows="3"><?= htmlspecialchars($item_edit['observacoes'] ?? '') ?></textarea>
            </div>
            
            <div style="grid-column: span 2; display: flex; gap: 10px;">
                <button type="submit" class="btn btn-salvar" style="flex: 1; height: 50px;">
                    <?= empty($item_edit) ? '➕ Registrar Procedimento' : '💾 Atualizar' ?>
                </button>
                <?php if ($item_edit): ?>
                <a href="financeiro.php" class="btn" style="background: #6b7280; color: white; height: 50px; line-height: 50px; text-align: center;">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- TABELA PROCEDIMENTOS -->
    <section class="form-section">
        <h3>📋 Registros Financeiros (<?= $resultado->num_rows ?>)</h3>
        <?php if ($resultado->num_rows == 0): ?>
            <div style="text-align:center; padding: 60px; color: #94a3b8;">
                <span style="font-size: 4rem; display: block; margin-bottom: 20px;">💸</span>
                <p>Nenhum procedimento financeiro cadastrado ainda.</p>
            </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Paciente</th>
                    <th>Procedimento</th>
                    <th style="text-align:right;">Valor</th>
                    <th>Data</th>
                    <th>Status</th>
                    <th>Pagamento</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = $resultado->fetch_assoc()): ?>
                <tr class="<?= $item['pago'] ? 'pago' : 'pendente' ?>">
                    <td><?= htmlspecialchars($item['paciente_nome'] ?? 'Sem paciente') ?></td>
                    <td style="font-weight: 500;"><?= htmlspecialchars($item['procedimento']) ?></td>
                    <td style="text-align:right; font-weight: 700; color: <?= $item['pago'] ? '#10b981' : '#ef4444' ?>;">
                        R$ <?= number_format($item['valor'], 2, ',', '.') ?>
                    </td>
                    <td><?= date('d/m/Y', strtotime($item['data_proc'])) ?></td>
                    <td style="font-size: 1.1rem;">
                        <?= $item['pago'] ? '✅ PAGO' : '⏳ PENDENTE' ?>
                    </td>
                    <td><?= $item['data_pagto'] ? date('d/m/Y', strtotime($item['data_pagto'])) : '-' ?></td>
                    <td>
                        <a href="?edit=<?= $item['id'] ?>" class="btn btn-edit" title="Editar">✏️</a>
                        <?php if (!$item['pago']): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Marcar como pago?')">
                            <input type="hidden" name="acao" value="marcar_pago">
                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn btn-pagar" title="Marcar Pago">💳</button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Deletar registro?')">
                            <input type="hidden" name="acao" value="deletar">
                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn btn-delete" title="Deletar">🗑️</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </section>
</main>

<script>
document.querySelector('input[name="procedimento"]').focus();
</script>
</body>
</html>
<?php $conn->close(); ?>
