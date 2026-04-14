<?php
$servidor = "Junior";
$servidor = "Bruna";
$servidor = "localhost";
$usuario  = "root";
$senha    = "";
$banco    = "clinica_bruna";

$id = $_GET['id'];
$sql = "SELECT * FROM pacientes WHERE id = $id";

$conn = new mysqli($servidor, $usuario, $senha, $banco);
$resultado = $conn->query($sql);

$p = $resultado->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Prontuário - <?php echo $p['nome']; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .ficha-container { background: white; padding: 40px; border-radius: 16px; border: 1px solid #e2e8f0; margin-bottom: 50px; }
        .secao-titulo { color: #c5a059; font-size: 1.2rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin: 30px 0 20px 0; text-transform: uppercase; letter-spacing: 1px; }
        .info-group { margin-bottom: 15px; padding: 10px; border-radius: 8px; background: #fcfcfc; }
        .label-premium { color: #64748b; font-weight: bold; text-transform: uppercase; font-size: 0.75rem; display: block; margin-bottom: 3px; }
        .valor-info { font-size: 1rem; color: #1e293b; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; }
        .destaque-plano { background: #fff9f0; border-left: 4px solid #c5a059; padding: 20px; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Dra. Bruna</h2>
        <a href="index.php">📊 Dashboard</a>
        <a href="pacientes.html">👥 Novo Cadastro</a>
        <a href="lista_pacientes.php" class="active">📋 Ver Prontuários</a>
    </div>

    <main class="main-content">
        <header>
            <h1>Prontuário Detalhado</h1>
            <p>Paciente: <strong><?php echo $p['nome']; ?></strong> pontuacao: <?php echo $_GET['pontos']; ?> </p>
        </header>

        <div class="ficha-container">
            <div class="secao-titulo">1. Identificação</div>
            <div class="grid-3">
                <div class="info-group"><span class="label-premium">CPF</span><div class="valor-info"><?php echo $p['cpf']; ?></div></div>
                <div class="info-group"><span class="label-premium">Nascimento</span><div class="valor-info"><?php echo date('d/m/Y', strtotime($p['data_nascimento'])); ?></div></div>
                <div class="info-group"><span class="label-premium">WhatsApp</span><div class="valor-info"><?php echo $p['whatsapp']; ?></div></div>
            </div>
            <div class="grid-3">
                <div class="info-group"><span class="label-premium">Profissão</span><div class="valor-info"><?php echo $p['profissao']; ?></div></div>
                <div class="info-group" style="grid-column: span 2;"><span class="label-premium">Endereço</span><div class="valor-info"><?php echo $p['endereco']; ?></div></div>
            </div>

            <div class="secao-titulo">2. Histórico de Saúde</div>
            <div class="grid-3">
                <div class="info-group"><span class="label-premium">Alergias</span><div class="valor-info"><?php echo $p['alergias']; ?></div></div>
                <div class="info-group"><span class="label-premium">Tratamento Atual</span><div class="valor-info"><?php echo $p['tratamento_atual']; ?></div></div>
                <div class="info-group"><span class="label-premium">Doença Preexistente</span><div class="valor-info"><?php echo $p['doenca_preexistente']; ?></div></div>
            </div>
            <div class="grid-3">
                <div class="info-group"><span class="label-premium">Grávida/Lactante?</span><div class="valor-info"><?php echo $p['gravida']; ?></div></div>
                <div class="info-group"><span class="label-premium">Usa Roacutan?</span><div class="valor-info"><?php echo $p['roacutan']; ?></div></div>
                <div class="info-group"><span class="label-premium">Fuma/Bebe?</span><div class="valor-info"><?php echo $p['fuma_bebe']; ?></div></div>
            </div>
            <div class="grid-3">
                <div class="info-group"><span class="label-premium">Histórico Herpes</span><div class="valor-info"><?php echo $p['herpes']; ?></div></div>
                <div class="info-group"><span class="label-premium">Reação Anestesia</span><div class="valor-info"><?php echo $p['anestesia_dentista']; ?></div></div>
            </div>

            <div class="secao-titulo">3. Histórico Estético</div>
            <div class="grid-3">
                <div class="info-group"><span class="label-premium">Procedimento Anterior</span><div class="valor-info"><?php echo $p['proc_anterior']; ?></div></div>
                <div class="info-group"><span class="label-premium">PMMA/Preenchimento</span><div class="valor-info"><?php echo $p['pmma_preenchimento']; ?></div></div>
                <div class="info-group"><span class="label-premium">Cirurgia Facial</span><div class="valor-info"><?php echo $p['cirurgia_facial']; ?></div></div>
            </div>
            <div class="info-group">
                <span class="label-premium">Evento Festivo Próximo?</span>
                <div class="valor-info"><?php echo $p['evento_festivo']; ?></div>
            </div>

            <div class="secao-titulo">4. Avaliação e Planejamento</div>
            <div class="info-group">
                <span class="label-premium">Queixa e Expectativa do Paciente</span>
                <div class="valor-info"><?php echo nl2br($p['expectativa_queixa']); ?></div>
            </div>
            <div class="info-group destaque-plano">
                <span class="label-premium">Planejamento Sugerido (Dra. Bruna)</span>
                <div class="valor-info"><strong><?php echo nl2br($p['avaliacao_plano']); ?></strong></div>
            </div>

            <br>
            <a href="lista_pacientes.php" style="color: #c5a059; text-decoration: none; font-weight: bold;">← Voltar para a lista</a>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>