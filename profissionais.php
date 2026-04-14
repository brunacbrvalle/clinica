<?php
include 'config.php';
$conn = getConnection();

$mensagem = "";
$tipo_msg = "";

// Criar tabela se não existir
$table_check = $conn->query("SHOW TABLES LIKE 'profissionais'");
if ($table_check->num_rows == 0) {
    $sql_create = "CREATE TABLE profissionais (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(255) NOT NULL,
        especialidade VARCHAR(255) NOT NULL,
        crm VARCHAR(50),
        telefone VARCHAR(20),
        email VARCHAR(255),
        ativo TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($sql_create);
    $mensagem = "✅ Tabela profissionais criada!";
    $tipo_msg = "success";
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $acao = $_POST['acao'] ?? '';
    
    $nome = trim($_POST['nome']);
    $especialidade = trim($_POST['especialidade']);
    $crm = trim($_POST['crm'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $id = (int)($_POST['id'] ?? 0);

    if (in_array($acao, ['adicionar', 'editar'])) {
        if (empty($nome) || empty($especialidade)) {
            $mensagem = "❌ Nome e especialidade obrigatórios";
            $tipo_msg = "error";
        } else {
            if ($acao == 'adicionar') {
                $stmt = safeQuery($conn, "INSERT INTO profissionais (nome, especialidade, crm, telefone, email, ativo) VALUES (?, ?, ?, ?, ?, ?)", "sssssi", [$nome, $especialidade, $crm, $telefone, $email, $ativo]);
            } else {
                $stmt = safeQuery($conn, "UPDATE profissionais SET nome=?, especialidade=?, crm=?, telefone=?, email=?, ativo=? WHERE id=?", "sssssii", [$nome, $especialidade, $crm, $telefone, $email, $ativo, $id]);
            }
            $mensagem = "✅ " . ucfirst($acao) . "d@!";
            $tipo_msg = "success";
        }
    }

    if ($acao == 'deletar') {
        $stmt = safeQuery($conn, "DELETE FROM profissionais WHERE id=?", "i", [$id]);
        $mensagem = "🗑️ Deletado@!";
        $tipo_msg = "success";
    }
}

// Listar profissionais
$stmt_list = $conn->prepare("SELECT * FROM profissionais ORDER BY nome");
$stmt_list->execute();
$profissionais = $stmt_list->get_result();

// Edit data
$item_edit = null;
$edit_id = (int)($_GET['edit'] ?? 0);
if ($edit_id > 0) {
    $stmt_edit = $conn->prepare("SELECT * FROM profissionais WHERE id=?");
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
    <title>👩‍⚕️ Profissionais | Dra. Bruna</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="stylesheet" href="style.css">
    <style>
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; align-items: end; }
        table th.status { width: 120px; }
        .ativo { color: #10b981; font-weight: bold; }
        .inativo { color: #ef4444; font-weight: bold; }
        .btn-toggle { background: #6b7280; padding: 4px 12px; font-size: 0.8rem; }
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
    <a href="profissionais.php" class="active">👩‍⚕️ Profissionais</a>
    <a href="agendamentos.php">🗓️ Agendamentos</a>
    <a href="configuracoes.php">⚙️ Configurações</a>
</nav>

<main class="main-content">
    <header>
        <h1>👩‍⚕️ Profissionais</h1>
        <p>Gerencie médicos e equipe da clínica.</p>
    </header>

    <?php if ($mensagem): ?>
    <div class="alert <?= $tipo_msg ?>">
        <?= $mensagem ?>
    </div>
    <?php endif; ?>

    <!-- FORM -->
    <section class="form-section">
        <h3><?= empty($item_edit) ? '➕ Novo Profissional' : '✏️ Editar: ' . htmlspecialchars($item_edit['nome']) ?></h3>
        <form method="POST" class="form-grid">
            <input type="hidden" name="acao" value="<?= empty($item_edit) ? 'adicionar' : 'editar' ?>">
            <input type="hidden" name="id" value="<?= $edit_id ?>">
            
            <div>
                <label>Nome Completo <span style="color:red">*</span></label>
                <input type="text" name="nome" value="<?= htmlspecialchars($item_edit['nome'] ?? '') ?>" required>
            </div>
            
            <div>
                <label>Especialidade <span style="color:red">*</span></label>
            
                <select class="form-select" aria-label="Selecione uma especialidade">
                    <option selected value="0"></option>
                    <option value="1">Periodontista</option>
                    <option value="2">Endodontista</option>
                    <option value="3">Harmonização Facial</option>
                </select>
            </div>
            
            <div>
                <label>CRM</label>
                <input type="text" name="crm" value="<?= htmlspecialchars($item_edit['crm'] ?? '') ?>">
            </div>
            
            <div>
                <label>Telefone</label>
                <input type="tel" name="telefone" value="<?= htmlspecialchars($item_edit['telefone'] ?? '') ?>">
            </div>
            
            <div>
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($item_edit['email'] ?? '') ?>">
            </div>
            
            <div>
                <label>Status</label>
                <label><input type="radio" name="ativo" value="1" <?= empty($item_edit['ativo']) || $item_edit['ativo'] ? 'checked' : '' ?>> Ativo</label>
                <label><input type="radio" name="ativo" value="0" <?= !empty($item_edit['ativo']) && !$item_edit['ativo'] ? 'checked' : '' ?>> Inativo</label>
            </div>
            
            <button type="submit" class="btn-salvar">Salvar Profissional</button>
            <?php if ($item_edit): ?>
            <a href="profissionais.php" class="btn" style="background:#6b7280;color:white;">Cancelar</a>
            <?php endif; ?>
        </form>
    </section>

    <!-- LISTA -->
    <section class="form-section">
        <h3>📋 Lista de Profissionais (<?= $profissionais->num_rows ?>)</h3>
        <?php if ($profissionais->num_rows == 0): ?>
            <p style="text-align:center;color:#94a3b8;padding:40px;">Nenhum profissional cadastrado.</p>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Especialidade</th>
                    <th>CRM</th>
                    <th>Telefone</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php while($prof = $profissionais->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($prof['nome']) ?></strong></td>
                    <td><?= htmlspecialchars($prof['especialidade']) ?></td>
                    <td><?= htmlspecialchars($prof['crm']) ?></td>
                    <td><?= htmlspecialchars($prof['telefone']) ?></td>
                    <td><?= htmlspecialchars($prof['email']) ?></td>
                    <td class="<?= $prof['ativo'] ? 'ativo' : 'inativo' ?>">
                        <?= $prof['ativo'] ? '🟢 Ativo' : '🔴 Inativo' ?>
                    </td>
                    <td>
                        <a href="?edit=<?= $prof['id'] ?>" class="btn btn-edit">Editar</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Deletar?')">
                            <input type="hidden" name="acao" value="deletar">
                            <input type="hidden" name="id" value="<?= $prof['id'] ?>">
                            <button type="submit" class="btn btn-delete">Deletar</button>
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

