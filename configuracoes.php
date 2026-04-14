<?php

include 'config.php';
$conn = getConnection();

$mensagem = "";
$tipo_msg = "";

// Criar tabela config
$table_check = $conn->query("SHOW TABLES LIKE 'config'");
if ($table_check->num_rows == 0) {
    $sql_create = "CREATE TABLE config (
        id INT AUTO_INCREMENT PRIMARY KEY,
        chave VARCHAR(100) UNIQUE NOT NULL,
        valor TEXT,
        tipo ENUM('text', 'number', 'bool', 'email') DEFAULT 'text',
        descricao TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($sql_create);
    
    // Valores padrão
    $defaults = [
        ['nome_clinica', 'Dra. Bruna Chianca - Harmonização Facial', 'text', 'Nome da clínica'],
        ['telefone', '(11) 99999-9999', 'text', 'Telefone principal'],
        ['whatsapp', '(11) 99999-9999', 'text', 'WhatsApp da clínica'],
        ['email', 'contato@dra-bruna.com', 'email', 'Email contato'],
        ['valor_consulta', '150.00', 'number', 'Valor consulta padrão'],
        ['endereco', 'Rua Exemplo, 123 - Centro', 'text', 'Endereço completo'],
        ['logo_path', 'logo.png', 'text', 'Caminho logo (upload depois)']
    ];
    
    foreach ($defaults as $d) {
        $stmt = $conn->prepare("INSERT IGNORE INTO config (chave, valor, tipo, descricao) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $d[0], $d[1], $d[2], $d[3]);
        $stmt->execute();
    }
    
    $mensagem = "✅ Tabela config + dados padrão criados!";
    $tipo_msg = "success";
}

// Salvar configuração
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $chave = trim($_POST['chave']);
    $valor = trim($_POST['valor']);
    $tipo = $_POST['tipo'] ?? 'text';
    
    if (!empty($chave) && !empty($valor)) {
        $stmt = $conn->prepare("INSERT INTO config (chave, valor, tipo) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE valor = ?, tipo = ?, updated_at = CURRENT_TIMESTAMP");
        $stmt->bind_param("sssss", $chave, $valor, $tipo, $valor, $tipo);
        if ($stmt->execute()) {
            $mensagem = "✅ Configuração salva!";
            $tipo_msg = "success";
        }
        $stmt->close();
    }
}

// Listar configurações
$config_list = $conn->query("SELECT * FROM config ORDER BY chave");
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>⚙️ Configurações | Dra. Bruna</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .config-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px; }
        .config-item { background: white; padding: 25px; border-radius: 12px; border: 1px solid #e2e8f0; }
        .config-key { font-weight: 700; color: #1e293b; margin-bottom: 10px; font-size: 1.1rem; }
        .config-value { font-size: 1.3rem; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; background: #f8fafc; }
        .config-type { color: #64748b; font-size: 0.85rem; margin-top: 5px; }
        .backup-btn { background: #10b981; color: white; padding: 15px 30px; border-radius: 8px; font-size: 1.1rem; border: none; cursor: pointer; margin: 20px 0; }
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
    <a href="agendamentos.php">🗓️ Agendamentos</a>
    <a href="configuracoes.php" class="active">⚙️ Configurações</a>
</nav>

<main class="main-content">
    <header>
        <h1>⚙️ Configurações da Clínica</h1>
        <p>Personalize nome, contatos e valores padrão.</p>
    </header>

    <?php if ($mensagem): ?>
    <div class="alert <?= $tipo_msg ?>">
        <?= $mensagem ?>
    </div>
    <?php endif; ?>

    <!-- FORM ADICIONAR CONFIG -->
    <section class="form-section">
        <h3>➕ Nova Configuração</h3>
        <form method="POST" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 20px; align-items: end;">
            <div>
                <label>Chave (identificador)</label>
                <input type="text" name="chave" placeholder="ex: valor_consulta" maxlength="100" required>
            </div>
            <div>
                <label>Valor</label>
                <input type="text" name="valor" placeholder="ex: 150.00" required>
            </div>
            <div>
                <label>Tipo</label>
                <select name="tipo">
                    <option value="text">Texto</option>
                    <option value="number">Número</option>
                    <option value="email">Email</option>
                    <option value="bool">Sim/Não</option>
                </select>
            </div>
            <button type="submit" class="btn-salvar" style="height: 55px; padding: 0 30px;">Adicionar/Salvar</button>
        </form>
    </section>

    <!-- CONFIGURAÇÕES ATUAIS -->
    <section class="form-section">
        <h3>📋 Configurações Ativas (<?= $config_list->num_rows ?>)</h3>
        <div class="config-grid">
            <?php while($config = $config_list->fetch_assoc()): ?>
            <div class="config-item">
                <div class="config-key"><?= htmlspecialchars($config['chave']) ?></div>
                <div class="config-value"><?= htmlspecialchars($config['valor']) ?></div>
                <div class="config-type"><?= ucfirst($config['tipo']) ?> • <?= $config['updated_at'] ?></div>
            </div>
            <?php endwhile; ?>
        </div>
        
        <!-- BACKUP DB -->
        <form method="POST" style="text-align: center;">
            <button type="submit" name="backup" class="backup-btn" onclick="return confirm('Baixar backup SQL?')">💾 Backup Banco Dados</button>
        </form>
    </section>
</main>

<?php
// Backup handler
if (isset($_POST['backup'])) {
    $tables = ['pacientes', 'estoque', 'financeiro', 'profissionais', 'agendamentos', 'config'];
    $sql_backup = "-- Backup Clinica Dra. Bruna - " . date('Y-m-d H:i') . "\n\n";
    
    foreach ($tables as $table) {
        $result = $conn->query("SELECT * FROM $table");
        $sql_backup .= "DROP TABLE IF EXISTS `$table`;\n";
        $create = $conn->query("SHOW CREATE TABLE $table");
        $sql_backup .= $create->fetch_assoc()['Create Table'] . ";\n\n";
        $sql_backup .= "INSERT INTO `$table` VALUES\n";
        
        $first = true;
        while ($row = $result->fetch_assoc()) {
            if (!$first) $sql_backup .= ",\n";
            $sql_backup .= "(";
            foreach ($row as $value) {
                $sql_backup .= $conn->real_escape_string($value ?? '') . ",";
            }
            $sql_backup = rtrim($sql_backup, ',') . ")";
            $first = false;
        }
        $sql_backup .= ";\n\n";
    }
    
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="backup_clinica_' . date('Y-m-d') . '.sql"');
    header('Content-Length: ' . strlen($sql_backup));
    echo $sql_backup;
    exit;
}
?>

<script>
document.querySelector('input[name="chave"]').focus();
</script>
</body>
</html>  

