<?php
// Configuração segura do banco
$servidor = "localhost";
$usuario  = "root";
$senha    = "";
$banco    = "clinica_bruna";

$conn = new mysqli($servidor, $usuario, $senha, $banco);
if ($conn->connect_error) {
    die("Erro conexão: " . $conn->connect_error);
}
$conn->set_charset("utf8");

// Inicializar mensagens
$mensagem = "";
$tipo_msg = "";

// CHECK SE TABELA EXISTE
$table_check = $conn->query("SHOW TABLES LIKE 'estoque'");
if ($table_check->num_rows == 0) {
    $mensagem = "❌ Tabela 'estoque' não encontrada!<br>Execute no phpMyAdmin:<br><code>USE clinica_bruna; CREATE TABLE estoque (id INT AUTO_INCREMENT PRIMARY KEY, produto VARCHAR(255), marca VARCHAR(255), lote VARCHAR(100), quantidade INT, validade DATE);</code>";
    $tipo_msg = "error";
} else {
    // PROCESSAR AÇÕES
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $acao = $_POST['acao'] ?? '';
        
        if ($acao == 'adicionar' || $acao == 'editar') {
            $produto = trim($_POST['produto']);
            $marca = trim($_POST['marca'] ?? '');
            $lote = trim($_POST['lote'] ?? '');
            $quantidade = (int)$_POST['quantidade'];
            $validade = $_POST['validade'];
            $id = (int)($_POST['id'] ?? 0);
            
            $erros = [];
            if (empty($produto)) $erros[] = "Produto obrigatório";
            if ($quantidade <= 0) $erros[] = "Quantidade > 0";
            if (empty($validade)) $erros[] = "Validade obrigatória";
            
            if (empty($erros)) {
                if ($acao == 'adicionar') {
                    $stmt = $conn->prepare("INSERT INTO estoque (produto, marca, lote, quantidade, validade) VALUES (?, ?, ?, ?, ?)");
                    if ($stmt) {
                        $stmt->bind_param("sssis", $produto, $marca, $lote, $quantidade, $validade);  // ✅ FIX: 'sssis'
                        $success = $stmt->execute();
                        $stmt->close();
                    }
                } else {
                    $stmt = $conn->prepare("UPDATE estoque SET produto=?, marca=?, lote=?, quantidade=?, validade=? WHERE id=?");
                    if ($stmt) {
                        $stmt->bind_param("sssis i", $produto, $marca, $lote, $quantidade, $validade, $id);  // ✅ FIX: 'sssis i'
                        $success = $stmt->execute();
                        $stmt->close();
                    }
                }
                
                if (isset($success) && $success) {
                    $mensagem = ($acao == 'adicionar') ? "✅ Adicionado!" : "✅ Atualizado!";
                    $tipo_msg = "success";
                } else {
                    $mensagem = "❌ Erro DB: " . $conn->error;
                    $tipo_msg = "error";
                }
            } else {
                $mensagem = implode("<br>", $erros);
                $tipo_msg = "error";
            }
        }
        
        if ($acao == 'deletar') {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("DELETE FROM estoque WHERE id=?");
            if ($stmt) {
                $stmt->bind_param("i", $id);
                $success = $stmt->execute();
                $stmt->close();
                if ($success) {
                    $mensagem = "🗑️ Deletado!";
                    $tipo_msg = "success";
                } else {
                    $mensagem = "Erro delete: " . $conn->error;
                    $tipo_msg = "error";
                }
            }
        }
    }

    // BUSCA PRODUTOS (simplificada e segura)
    $busca = $_GET['busca'] ?? '';
    $total_qtd = 0;
    if (!empty($busca)) {
        $sql = "SELECT * FROM estoque WHERE produto LIKE ? OR marca LIKE ? ORDER BY validade ASC";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $termo = "%$busca%";
            $stmt->bind_param("ss", $termo, $termo);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $stmt->close();
        } else {
            $resultado = false;
        }
    } else {
        $resultado = $conn->query("SELECT * FROM estoque ORDER BY validade ASC");
    }
    
    $total_itens = $resultado ? $resultado->num_rows : 0;
    if ($resultado) {
        $rows = [];
        while($row = $resultado->fetch_assoc()) {
            $total_qtd += (int)$row['quantidade'];
            $rows[] = $row;
        }
        $resultado->data_seek(0); // Reset para tabela
    }
}

// DADOS EDIT
$item_edit = null;
if (!empty($_GET['edit']) && isset($conn)) {
    $edit_id = (int)$_GET['edit'];
    $edit_stmt = $conn->prepare("SELECT * FROM estoque WHERE id=?");
    if ($edit_stmt) {
        $edit_stmt->bind_param("i", $edit_id);
        $edit_stmt->execute();
        $item_edit = $edit_stmt->get_result()->fetch_assoc();
        $edit_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💉 Estoque | Dra. Bruna</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-weight: 500; }
        .alert.success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert.error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .search-box input { width: 300px; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; }
        .stats { display: flex; gap: 20px; margin: 20px 0; flex-wrap: wrap; }
        .stat-card { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 20px; border-radius: 12px; text-align: center; min-width: 120px; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        th, td { padding: 16px 12px; text-align: left; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #475569; font-weight: 600; font-size: 0.85rem; letter-spacing: 0.5px; }
        tr:hover { background: #f8fafc !important; }
        .btn { @include button; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-size: 0.85rem; margin: 0 4px 4px 0; transition: all 0.2s; }
        .btn-edit { background: #c5a059; color: white; }
        .btn-delete { background: #ef4444; color: white; }
        .status-badge { padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-vencido { background: #fee2e2; color: #dc2626; }
        .status-proximo { background: #fef3c7; color: #d97706; }
        .status-ok { background: #d1fae5; color: #059669; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 20px; align-items: end; }
        code { background: #1e293b; color: #c5a059; padding: 15px; border-radius: 8px; font-family: monospace; white-space: pre-wrap; margin: 10px 0; }
        @media (max-width: 768px) { .stats { flex-direction: column; } .form-grid { grid-template-columns: 1fr; } table { font-size: 0.9em; } th, td { padding: 12px 8px; } }
    </style>
</head>
<body>
    <nav class="sidebar">
        <h2>Gestão Clínica</h2>
        <a href="index.php">📊 Dashboard</a>
        <a href="pacientes.html">👥 Pacientes</a>
        <a href="lista_pacientes.php">📋 Prontuários</a>
        <a href="estoque.php" class="active">💉 Estoque</a>
    </nav>

    <main class="main-content">
        <header>
            <h1>💉 Controle de Estoque</h1>
            <p>Gerencie insumos médicos com alertas inteligentes de validade.</p>
        </header>

        <?php if ($mensagem): ?>
        <div class="alert <?= $tipo_msg ?>">
            <?= $mensagem ?>
        </div>
        <?php endif; ?>

        <?php if (isset($table_check) && $table_check->num_rows > 0): ?>
        
        <!-- STATS -->
        <div class="stats">
            <div class="stat-card">
                <div style="font-size: 2rem; font-weight: 700; color: #c5a059;"><?= $total_itens ?></div>
                <div style="color: #64748b; font-size: 0.9rem;">Itens ativos</div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; font-weight: 700; color: #059669;"><?= $total_qtd ?></div>
                <div style="color: #64748b; font-size: 0.9rem;">Unidades totais</div>
            </div>
        </div>

        <!-- BUSCA -->
        <section class="form-section">
            <form method="GET" style="display: flex; gap: 10px; max-width: 600px;">
                <input type="text" name="busca" placeholder="🔍 Procurar produto ou marca..." value="<?= htmlspecialchars($busca ?? '') ?>">
                <button type="submit" class="btn-salvar" style="white-space: nowrap;">Buscar</button>
                <?php if (!empty($busca)): ?>
                <a href="estoque.php" class="btn" style="background: #6b7280;">× Limpar</a>
                <?php endif; ?>
            </form>
        </section>

        <!-- FORM PRINCIPAL -->
        <section class="form-section">
            <h3><?= empty($_GET['edit']) ? '➕ Novo Insumo' : '✏️ Editar: ' . htmlspecialchars($item_edit['produto'] ?? '') ?></h3>
            <form method="POST" class="form-grid">
                <input type="hidden" name="acao" value="<?= empty($_GET['edit']) ? 'adicionar' : 'editar' ?>">
                <input type="hidden" name="id" value="<?= (int)($_GET['edit'] ?? 0) ?>">
                
                <div class="form-group">
                    <label>Produto <span style="color:#ef4444">*</span></label>
                    <input type="text" name="produto" value="<?= htmlspecialchars($item_edit['produto'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Marca</label>
                    <input type="text" name="marca" value="<?= htmlspecialchars($item_edit['marca'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Lote</label>
                    <input type="text" name="lote" value="<?= htmlspecialchars($item_edit['lote'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Quantidade <span style="color:#ef4444">*</span></label>
                    <input type="number" name="quantidade" min="1" value="<?= $item_edit['quantidade'] ?? '' ?>" required>
                </div>
                <div class="form-group">
                    <label>Validade <span style="color:#ef4444">*</span></label>
                    <input type="date" name="validade" value="<?= $item_edit['validade'] ?? '' ?>" required>
                </div>
                <button type="submit" class="btn-salvar" style="grid-column: span 2; justify-self: start;">
                    <?= empty($_GET['edit']) ? '➕ Adicionar Insumo' : '💾 Atualizar' ?>
                </button>
                <?php if (!empty($_GET['edit'])): ?>
                <a href="estoque.php" class="btn" style="background:#6b7280; grid-column: span 2;">❌ Cancelar</a>
                <?php endif; ?>
            </form>
        </section>

        <!-- TABELA -->
        <section class="form-section">
            <h3>📋 Estoque Atual (<?= $total_itens ?> itens)</h3>
            <?php if ($total_itens == 0): ?>
                <div style="text-align:center; padding:60px; color:#94a3b8;">
                    <div style="font-size:4rem; margin-bottom:20px;">📦</div>
                    <p>Estoque vazio. Cadastre o primeiro insumo!</p>
                </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Marca</th>
                        <th>Lote</th><th>Est.</th>
                        <th>Validade</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($item = $resultado->fetch_assoc()): 
                        $hoje = new DateTime();
                        $venc = new DateTime($item['validade']);
                        $dias = $hoje->diff($venc)->days;
                        $status_class = $venc < $hoje ? 'status-vencido' : ($dias < 30 ? 'status-proximo' : 'status-ok');
                        $status_emoji = $venc < $hoje ? '🔴' : ($dias < 30 ? '🟡' : '🟢');
                    ?>
                    <tr>
                        <td style="font-weight:500;"><?= htmlspecialchars($item['produto']) ?></td>
                        <td><?= htmlspecialchars($item['marca'] ?: '-') ?></td>
                        <td style="font-family:monospace; opacity:0.8;"><?= htmlspecialchars($item['lote'] ?: '-') ?></td>
                        <td style="font-weight:700; color:#059669;"><?= $item['quantidade'] ?></td>
                        <td><?= date('d/m/Y', strtotime($item['validade'])) ?></td>
                        <td><span class="status-badge <?= $status_class ?>">
                            <?= $status_emoji ?> <?= $status_class == 'status-vencido' ? 'Vencido' : ($dias < 30 ? "Próximo ($dias dias)" : 'OK') ?>
                        </span></td>
                        <td>
                            <a href="?edit=<?= $item['id'] ?>" class="btn btn-edit" title="Editar">✏️</a>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Deletar <?= htmlspecialchars($item['produto']) ?>?')">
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
        <?php endif; ?>
    </main>
    <script>document.querySelector('input[name="produto"]').focus();</script>
</body>
</html><?php $conn->close(); ?>
