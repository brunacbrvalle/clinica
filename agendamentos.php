<?php
include 'config.php';
$conn = getConnection();

$mensagem = "";
$tipo_msg = "";

// Criar tabela agendamentos
$table_check = $conn->query("SHOW TABLES LIKE 'agendamentos'");
if ($table_check->num_rows == 0) {
    $sql_create = "CREATE TABLE agendamentos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        paciente_id INT NULL,
        profissional_id INT NULL,
        data_hora DATETIME NOT NULL,
        status ENUM('agendado', 'confirmado', 'realizado', 'cancelado') DEFAULT 'agendado',
        observacoes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
        FOREIGN KEY (profissional_id) REFERENCES profissionais(id)
    )";
    $conn->query($sql_create);
    $mensagem = "✅ Tabela agendamentos criada!";
    $tipo_msg = "success";
}

// Processar
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $acao = $_POST['acao'] ?? '';
    
    $paciente_id = (int)($_POST['paciente_id'] ?? 0);
    $profissional_id = (int)($_POST['profissional_id'] ?? 0);
    $data_hora = $_POST['data_hora'];
    $status = $_POST['status'] ?? 'agendado';
    $observacoes = trim($_POST['observacoes'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if (in_array($acao, ['adicionar', 'editar'])) {
        if (empty($data_hora)) {
            $mensagem = "❌ Data/Hora obrigatória";
            $tipo_msg = "error";
        } else {
            if ($acao == 'adicionar') {
                $stmt = $conn->prepare("INSERT INTO agendamentos (paciente_id, profissional_id, data_hora, status, observacoes) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iisss", $paciente_id, $profissional_id, $data_hora, $status, $observacoes);
            } else {
                $stmt = $conn->prepare("UPDATE agendamentos SET paciente_id=?, profissional_id=?, data_hora=?, status=?, observacoes=? WHERE id=?");
                $stmt->bind_param("iisssi", $paciente_id, $profissional_id, $data_hora, $status, $observacoes, $id);
            }
            $stmt->execute();
            $mensagem = "✅ " . ucfirst($acao) . "do!";
            $tipo_msg = "success";
            $stmt->close();
        }
    }

    if ($acao == 'deletar') {
        $stmt = $conn->prepare("DELETE FROM agendamentos WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $mensagem = "🗑️ Cancelado!";
        $tipo_msg = "success";
    }
}

// Filtros
$filtro_data = $_GET['data'] ?? date('Y-m-d');
$filtro_profissional = (int)($_GET['profissional'] ?? 0);

// Próximos 7 dias para dashboard
$hoje = date('Y-m-d');
$proximos = $conn->query("SELECT COUNT(*) as proximos FROM agendamentos WHERE data_hora >= '$hoje 00:00:00' AND status IN ('agendado', 'confirmado') LIMIT 7");

// Lista
$pacientes = $conn->query("SELECT id, nome FROM pacientes ORDER BY nome LIMIT 20");
$profissionais = $conn->query("SELECT id, nome FROM profissionais WHERE ativo=1 ORDER BY nome");

$where = [];
$params = [];
$types = '';
if ($filtro_data) {
    $where[] = "DATE(data_hora) = ?";
    $params[] = $filtro_data;
    $types .= 's';
}
if ($filtro_profissional) {
    $where[] = "profissional_id = ?";
    $params[] = $filtro_profissional;
    $types .= 'i';
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$sql_list = "SELECT a.*, p.nome as paciente_nome, pr.nome as profissional_nome 
             FROM agendamentos a 
             LEFT JOIN pacientes p ON a.paciente_id = p.id
             LEFT JOIN profissionais pr ON a.profissional_id = pr.id 
             $where_sql ORDER BY a.data_hora ASC";
$stmt_list = $conn->prepare($sql_list);
if (!empty($params)) {
    $stmt_list->bind_param($types, ...$params);
}
$stmt_list->execute();
$resultado = $stmt_list->get_result();

// Edit
$item_edit = null;
$edit_id = (int)($_GET['edit'] ?? 0);
if ($edit_id) {
    $stmt_edit = $conn->prepare("SELECT * FROM agendamentos WHERE id=?");
    $stmt_edit->bind_param("i", $edit_id);
    $stmt_edit->execute();
    $item_edit = $stmt_edit->get_result()->fetch_assoc();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🗓️ Agendamentos | Dra. Bruna</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .filters-agenda { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .calendar-week { background: linear-gradient(90deg, #f8fafc 0%, #e2e8f0 100%); padding: 20px; border-radius: 12px; margin-bottom: 20px; text-align: center; }
        table { table-layout: fixed; }
        th.time { width: 120px; }
        td.time { font-family: monospace; background: #f8fafc; }
        .status-agendado { background: #fef3c7; color: #d97706; }
        .status-confirmado { background: #d1fae5; color: #059669; }
        .status-realizado { background: #d1fae5; color: #059669; }
        .status-cancelado { background: #fee2e2; color: #dc2626; }
    </style>
</head>
<body>
<nav class="sidebar">
    <h2>Gestão Clínica</h2>
    <a href="index.php">📊 Dashboard</a>
    <a href="pacientes.html">👥 Pacientes</a>
    <a href="lista_pacientes.php">📋 Prontuários</a>
    <a href="estoque.php">💉 Estoque</a>
    <a href="financeiro.php">💰 Financeiro</a>
    <a href="profissionais.php">👩‍⚕️ Profissionais</a>
    <a href="agendamentos.php" class="active">🗓️ Agendamentos</a>
    <a href="configuracoes.php">⚙️ Configurações</a>
</nav>

<main class="main-content">
    <header>
        <h1>🗓️ Agendamentos</h1>
        <p>Gerencie consultas e procedimentos da clínica.</p>
    </header>

    <?php if ($mensagem): ?>
    <div class="alert <?= $tipo_msg ?>">
        <?= $mensagem ?>
    </div>
    <?php endif; ?>

    <!-- PRÓXIMOS AGENDAMENTOS -->
    <div class="calendar-week">
        <h3>📅 Próximos 7 dias: <?= $proximos->fetch_assoc()['proximos'] ?> agendamentos</h3>
    </div>

    <!-- FILTROS -->
    <section class="form-section">
        <h3>Filtros</h3>
        <form method="GET" class="filters-agenda">
            <div>
                <label>Data</label>
                <input type="date" name="data" value="<?= htmlspecialchars($filtro_data) ?>">
            </div>
            <div>
                <label>Profissional</label>
                <select name="profissional">
                    <option value="">Todos</option>
                    <?php while($pr = $profissionais->fetch_assoc()): ?>
                    <option value="<?= $pr['id'] ?>" <?= $filtro_profissional == $pr['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($pr['nome']) ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div style="align-self: end;">
                <button type="submit" class="btn-salvar">Filtrar</button>
            </div>
        </form>
    </section>

    <!-- NOVO AGENDAMENTO -->
    <section class="form-section">
        <h3><?= empty($item_edit) ? '➕ Novo Agendamento' : '✏️ Editar Agendamento' ?></h3>
        <form method="POST" class="form-grid">
            <input type="hidden" name="acao" value="<?= empty($item_edit) ? 'adicionar' : 'editar' ?>">
            <input type="hidden" name="id" value="<?= $edit_id ?>">
            
            <div>
                <label>Paciente</label>
                <select name="paciente_id">
                    <option value="">Sem paciente (venda avulsa)</option>
                    <?php $pacientes->data_seek(0); while($p = $pacientes->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>" <?= ($item_edit['paciente_id'] ?? 0) == $p['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['nome']) ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div>
                <label>Profissional</label>
                <select name="profissional_id">
                    <option value="">Dra. Bruna (padrão)</option>
                    <?php $profissionais->data_seek(0); while($pr = $profissionais->fetch_assoc()): ?>
                    <option value="<?= $pr['id'] ?>" <?= ($item_edit['profissional_id'] ?? 0) == $pr['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($pr['nome']) ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div>
                <label>Data/Hora <span style="color:red">*</span></label>
                <input type="datetime-local" name="data_hora" value="<?= $item_edit['data_hora'] ?? '' ?>" required>
            </div>
            
            <div>
                <label>Status</label>
                <select name="status">
                    <option value="agendado" <?= ($item_edit['status'] ?? 'agendado') == 'agendado' ? 'selected' : '' ?>>Agendado</option>
                    <option value="confirmado" <?= ($item_edit['status'] ?? '') == 'confirmado' ? 'selected' : '' ?>>Confirmado</option>
                    <option value="realizado" <?= ($item_edit['status'] ?? '') == 'realizado' ? 'selected' : '' ?>>Realizado</option>
                    <option value="cancelado" <?= ($item_edit['status'] ?? '') == 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
                </select>
            </div>
            
            <div style="grid-column: span 2;">
                <label>Observações</label>
                <textarea name="observacoes" rows="3"><?= htmlspecialchars($item_edit['observacoes'] ?? '') ?></textarea>
            </div>
            
            <button type="submit" class="btn-salvar">Salvar Agendamento</button>
            <?php if ($item_edit): ?>
            <a href="agendamentos.php" class="btn" style="background:#6b7280;color:white;">Cancelar</a>
            <?php endif; ?>
        </form>
    </section>

    <!-- LISTA AGENDAMENTOS -->
    <section class="form-section">
        <h3>📋 Agenda (<?= $resultado->num_rows ?> registros)</h3>
        <?php if ($resultado->num_rows == 0): ?>
            <p style="text-align:center;color:#94a3b8;padding:40px;">Nenhum agendamento encontrado.</p>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Hora</th>
                    <th>Paciente</th>
                    <th>Profissional</th>
                    <th>Status</th>
                    <th>Observações</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php while($item = $resultado->fetch_assoc()): ?>
                <tr class="status-<?= $item['status'] ?>">
                    <td><strong><?= date('H:i', strtotime($item['data_hora'])) ?></strong><br>
                    <small><?= date('d/m/Y', strtotime($item['data_hora'])) ?></small></td>
                    <td><?= htmlspecialchars($item['paciente_nome'] ?? 'Avulsa') ?></td>
                    <td><?= htmlspecialchars($item['profissional_nome'] ?? 'Dra. Bruna') ?></td>
                    <td><span class="status-<?= $item['status'] ?>"><?= ucfirst($item['status']) ?></span></td>
                    <td><?= htmlspecialchars(substr($item['observacoes'], 0, 50)) ?>...</td>
                    <td>
                        <a href="?edit=<?= $item['id'] ?>" class="btn btn-edit">Editar</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Cancelar agendamento?')">
                            <input type="hidden" name="acao" value="deletar">
                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn btn-delete">Cancelar</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
