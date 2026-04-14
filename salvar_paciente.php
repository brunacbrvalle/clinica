<?php
// Configurações de conexão
$servidor = "localhost";
$usuario  = "root";
$senha    = "";
$banco    = "clinica_bruna"; // Nome que está na sua foto

// Criando a conexão
$conn = new mysqli($servidor, $usuario, $senha, $banco);

// Checando a conexão
if ($conn->connect_error) {
    die("Erro de conexão: " . $conn->connect_error);
}

// Recebendo os valores do formulário (o que está no 'name' do HTML)
$nome = $_POST['nome'];
$cpf = $_POST['cpf'];
$data_nascimento = $_POST['data_nascimento'];
$whatsapp = $_POST['whatsapp'];
$profissao = $_POST['profissao'];
$endereco = $_POST['endereco'];
$alergias = $_POST['alergias'];
$tratamento_atual = $_POST['tratamento_atual'];
$doenca_preexistente = $_POST['doenca_preexistente'];
$proc_anterior = $_POST['proc_anterior'];
$anestesia_dentista = $_POST['anestesia_dentista'];
$gravida = $_POST['gravida'];
$roacutan = $_POST['roacutan'];
$fuma_bebe = $_POST['fuma_bebe'];
$herpes = $_POST['herpes'];
$pmma_preenchimento = $_POST['pmma_preenchimento'];
$cirurgia_facial = $_POST['cirurgia_facial'];
$evento_festivo = $_POST['evento_festivo'];
$expectativa_queixa = $_POST['expectativa_queixa'];
$avaliacao_plano = $_POST['avaliacao_plano'];

// Criando o comando SQL (A ordem deve ser a mesma das colunas na sua foto)
$sql = "INSERT INTO pacientes (nome, cpf, data_nascimento, whatsapp, profissao, endereco, alergias, tratamento_atual, doenca_preexistente, proc_anterior, anestesia_dentista, gravida, roacutan, fuma_bebe, herpes, pmma_preenchimento, cirurgia_facial, evento_festivo, expectativa_queixa, avaliacao_plano) 
        VALUES ('$nome', '$cpf', '$data_nascimento', '$whatsapp', '$profissao', '$endereco', '$alergias', '$tratamento_atual', '$doenca_preexistente', '$proc_anterior', '$anestesia_dentista', '$gravida', '$roacutan', '$fuma_bebe', '$herpes', '$pmma_preenchimento', '$cirurgia_facial', '$evento_festivo', '$expectativa_queixa', '$avaliacao_plano')";

// Executando e verificando
if ($conn->query($sql) === TRUE) {
    echo "<script>
            alert('Paciente cadastrado com sucesso!');
            window.location.href = 'pacientes.html';
          </script>";
} else {
    echo "Erro ao salvar: " . $conn->error;
}

$conn->close();
?>