<?php
$servidor = "localhost";
$usuario  = "root";
$senha    = "";
$banco    = "clinica_bruna";

$conn = new mysqli($servidor, $usuario, $senha, $banco);

if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Aqui nós apenas contamos quantos pacientes existem, sem buscar ID nenhum
$sql_total = "SELECT COUNT(id) as total FROM pacientes";
$resultado_total = $conn->query($sql_total);
$dados = $resultado_total->fetch_assoc();
$total_pacientes = $dados['total'];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | Dra. Bruna</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="sidebar">
        <h2>Gestão Clínica</h2>
        <a href="index.php" class="active">📊 Dashboard</a>
        <a href="pacientes.html">👥 Novo Cadastro</a>
        <a href="lista_pacientes.php">📋 Ver Prontuários</a>
        <a href="estoque.php">💉 Estoque</a>
<a href="financeiro.php">💰 Financeiro</a>
    </nav>

    <main class="main-content">
        <header>
            <h1>Bem-vinda, Dra. Bruna</h1>
            <p>Resumo da sua clínica hoje.</p>
        </header>

        <div class="card-grid">
            <div class="card">
                <h3>Pacientes Cadastrados</h3>
                <p><?php echo $total_pacientes; ?></p>
            </div>

            <div class="card">
                <h3>Procedimentos (Mês)</h3>
                <p>0</p>
            </div>

            <div class="card">
                <h3>Alertas de Retorno</h3>
                <p>2</p>
            </div>
        </div>

        <section class="form-section">
            <h3>Ações Rápidas</h3>
            <div style="display: flex; gap: 15px; margin-top: 15px;">
                <a href="pacientes.html" class="btn-salvar" style="text-decoration: none; padding: 10px 20px; color: white; background: #c5a059; border-radius: 8px;">Novo Prontuário</a>
                <a href="lista_pacientes.php" class="btn-salvar" style="text-decoration: none; padding: 10px 20px; color: white; background: #1e293b; border-radius: 8px;">Ver Lista de Pacientes</a>
            </div>
        </section>
    </main>
</body>
</html>
<?php $conn->close(); ?>