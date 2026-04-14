<?php
$servidor = "localhost";
$usuario  = "root";
$senha    = "";
$banco    = "clinica_bruna";

$conn = new mysqli($servidor, $usuario, $senha, $banco);

// Busca os pacientes no banco
$sql = "SELECT id, nome, cpf, whatsapp FROM pacientes ORDER BY nome ASC";
$resultado = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Pacientes | Dra. Bruna</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Estilo extra para a tabela */
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background-color: #f1f5f9; color: #64748b; font-size: 0.8rem; text-transform: uppercase; }
        tr:hover { background-color: #f8fafc; }
        .btn-view { color: #c5a059; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
<nav class="sidebar">
        <h2>Gestão Clínica</h2>
        <a href="index.php">📊 Dashboard</a>
        <a href="pacientes.html">👥 Novo Cadastro</a>
        <a href="lista_pacientes.php" class="active">📋 Ver Prontuários</a>
        <a href="estoque.php">💉 Estoque</a>
        <a href="financeiro.php">💰 Financeiro</a>
        <a href="profissionais.php">👩‍⚕️ Profissionais</a>
        <a href="agendamentos.php">🗓️ Agendamentos</a>
        <a href="configuracoes.php">⚙️ Configurações</a>
    </nav>

    <main class="main-content">
        <header>
            <h1>Prontuários Cadastrados</h1>
            <p>Lista de pacientes e acesso rápido aos dados de anamnese.</p>
        </header>

        <section class="form-section">
            <table>
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>CPF</th>
                        <th>WhatsApp</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($resultado->num_rows > 0) {
                        while($row = $resultado->fetch_assoc()) {
                            echo "<tr>
                                    <td>" . $row["nome"] . "</td>
                                    <td>" . $row["cpf"] . "</td>
                                    <td>" . $row["whatsapp"] . "</td>
                                    <td><a href='ver_ficha.php?id=" . $row["id"] . "' class='btn-view'>Visualizar Ficha</a></td>
                                  </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4'>Nenhum paciente encontrado.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
<?php $conn->close(); ?>