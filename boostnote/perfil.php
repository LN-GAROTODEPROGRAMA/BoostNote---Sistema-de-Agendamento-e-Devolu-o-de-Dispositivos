<?php
session_start();
include 'conexao.php';

// Redireciona se o usuário não estiver logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = intval($_SESSION['usuario_id']);

// Busca dados do usuário (nome e avatar)
$stmt_usuario = $conexao->prepare("SELECT nome, avatar FROM usuarios WHERE id = ?");
$nome = "Nome não encontrado";
$avatar = null;

if ($stmt_usuario) {
    $stmt_usuario->bind_param("i", $usuario_id);
    $stmt_usuario->execute();
    $stmt_usuario->bind_result($nome, $avatar);
    $stmt_usuario->fetch();
    $stmt_usuario->close();
}

// Define o caminho do avatar ou um ícone padrão
$caminho_avatar = ($avatar) ? 'uploads/avatares/' . htmlspecialchars($avatar) : 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/icons/person-circle.svg';

// Busca histórico de empréstimos do usuário
$stmt_historico = $conexao->prepare("
    SELECT e.nome, h.data_retirada, h.data_devolucao
    FROM historico_emprestimos h
    INNER JOIN equipamentos e ON h.equipamento_id = e.id
    WHERE h.usuario_id = ?
    ORDER BY h.data_retirada DESC
");

$resultado_historico = false;
if ($stmt_historico) {
    $stmt_historico->bind_param("i", $usuario_id);
    $stmt_historico->execute();
    $resultado_historico = $stmt_historico->get_result();
    $stmt_historico->close();
}
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil - BoostNote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .avatar-circle {
            border-radius: 50%;
            width: 150px;
            height: 150px;
            object-fit: cover;
            border: 4px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.2);
        }
        .avatar-container {
            position: relative;
            display: inline-block;
        }
        .edit-icon {
            position: absolute;
            bottom: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            padding: 8px;
            cursor: pointer;
            transition: background 0.3s ease;
            backdrop-filter: blur(5px);
            border: 2px solid rgba(255, 255, 255, 0.2);
            width: 40px; 
            height: 40px; 
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .edit-icon:hover {
            background: rgba(255, 255, 255, 0.5);
        }
        .text-center-flex {
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease-infinite] text-white min-h-screen flex flex-col items-center p-4 md:p-8">

    <!-- Navbar -->
   <nav class="w-full flex justify-between items-center py-4 px-6 fixed top-0 left-0 z-50">
        <div class="text-2xl md:text-3xl font-bold tracking-widest drop-shadow-lg">BoostNote</div>
    <a href="tela_inicial.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base">
        <i class="bi bi-box-arrow-right"></i> Voltar
    </a>
    </nav>
    
    <h1 class="text-4xl md:text-5xl font-extrabold mb-8 drop-shadow-lg mt-20 md:mt-28">Meu Perfil</h1>

    <!-- Container -->
    <div class="bg-white/10 backdrop-blur-md rounded-[2rem] p-8 md:p-14 max-w-4xl w-full text-center shadow-2xl animate-[fadeInUp_0.8s_ease-out_forwards]">
        
        <!-- Mensagens de feedback -->
        <?php if (isset($_GET['sucesso']) && $_GET['sucesso'] == 'nome_atualizado'): ?>
            <div class="bg-green-500 text-white font-bold p-4 rounded-lg mb-6">
                Nome atualizado com sucesso!
            </div>
        <?php elseif (isset($_GET['erro']) && $_GET['erro'] == 'nome_vazio'): ?>
            <div class="bg-red-500 text-white font-bold p-4 rounded-lg mb-6">
                O nome não pode ser vazio.
            </div>
        <?php elseif (isset($_GET['erro'])): ?>
            <div class="bg-red-500 text-white font-bold p-4 rounded-lg mb-6">
                Ocorreu um erro ao atualizar o nome. Tente novamente.
            </div>
        <?php endif; ?>

        <div class="flex flex-col items-center mb-8">
            <div class="avatar-container">
                <?php if ($avatar): ?>
                    <img src="<?= $caminho_avatar ?>" alt="Foto de Perfil" class="avatar-circle">
                <?php else: ?>
                    <div class="avatar-circle flex items-center justify-center text-8xl text-white/90">
                        <i class="bi bi-person-circle"></i>
                    </div>
                <?php endif; ?>
                <a href="upload_foto.php" class="edit-icon">
                    <i class="bi bi-pencil-fill text-white text-lg"></i>
                </a>
            </div>
            
            <!-- Contêiner do nome e ícone de edição -->
            <div id="nomeDisplay" class="flex items-center justify-center mt-4">
                <h2 class="text-2xl md:text-3xl font-semibold"><?= htmlspecialchars($nome ?? '') ?></h2>
                <button id="editNameBtn" class="ml-4 text-white/70 hover:text-white transition-colors duration-300">
                    <i class="bi bi-pencil-square text-2xl"></i>
                </button>
            </div>

            <!-- Formulário de edição de nome (inicialmente oculto) -->
            <form id="editNameForm" method="POST" action="editar_nome.php" class="hidden flex flex-col sm:flex-row items-center mt-4" onsubmit="return validateName()">
                <input type="text" name="novo_nome" id="novo_nome" value="<?= htmlspecialchars($nome ?? '') ?>" class="w-full sm:w-auto bg-white/20 text-white placeholder-white/70 rounded-full px-4 py-2 border border-white/30 focus:outline-none focus:ring-2 focus:ring-white/50 mb-2 sm:mb-0 sm:mr-2" minlength="4">
                <div class="flex">
                    <button type="submit" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 text-sm md:text-base font-semibold mr-2">Salvar</button>
                    <button type="button" id="cancelEditBtn" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 text-sm md:text-base font-semibold">Cancelar</button>
                </div>
            </form>
            <p id="nameError" class="text-red-400 mt-2 hidden">O nome deve ter no mínimo 4 caracteres.</p>
        </div>

        <h3 class="text-xl md:text-2xl font-semibold mb-4">Histórico de Empréstimos e Devoluções</h3>

        <!-- Tabela de histórico -->
        <div class="table-responsive w-full overflow-x-auto">
            <table class="w-full text-left rounded-xl overflow-hidden bg-white/10 backdrop-blur-sm shadow-xl border-collapse">
                <thead class="bg-white/20">
                    <tr>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Equipamento</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Retirada</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Devolução</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($resultado_historico && $resultado_historico->num_rows > 0) {
                        while ($item = $resultado_historico->fetch_assoc()) {
                            echo "<tr>
                                    <td class='p-4 border-t border-white/10'>" . htmlspecialchars($item['nome']) . "</td>
                                    <td class='p-4 border-t border-white/10'>" . htmlspecialchars($item['data_retirada']) . "</td>
                                    <td class='p-4 border-t border-white/10'>" . htmlspecialchars($item['data_devolucao'] ?? 'Emprestado') . "</td>
                                  </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='3' class='p-4 border-t border-white/10 text-center'>Nenhum registro de empréstimo encontrado.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

         <div id="modalSair" class="fixed inset-0 bg-black/50 z-50 hidden justify-center items-center p-4">
        <div class="bg-white/10 backdrop-blur-md rounded-3xl p-8 max-w-sm w-full text-center shadow-2xl">
            <div class="flex justify-center gap-4">
                <a href="tela_inicial.php" id="confirmarSair" class="py-3 px-8 font-bold border-2 border-white rounded-full bg-white text-purple-600 no-underline transition-all duration-300 hover:bg-purple-600 hover:text-white">Sim</a>
                <button id="cancelarSair" class="py-3 px-8 font-bold border-2 border-white rounded-full bg-transparent text-white no-underline transition-all duration-300 hover:bg-white hover:text-purple-600">Cancelar</button>
            </div>
        </div>
    </div>

        <div class="mt-8">
            <a href="tela_inicial.php" class="mt-8 inline-block bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-3 px-8 text-sm md:text-base font-semibold">Voltar</a>
        </div>
    </div>

    <!-- JavaScript para alternar o formulário de edição de nome -->
    <script>
        const nameDisplay = document.getElementById('nomeDisplay');
        const editNameBtn = document.getElementById('editNameBtn');
        const editNameForm = document.getElementById('editNameForm');
        const cancelEditBtn = document.getElementById('cancelEditBtn');
        const nameError = document.getElementById('nameError');
        const novoNomeInput = document.getElementById('novo_nome');

        // Exibe o formulário de edição e esconde o nome
        editNameBtn.addEventListener('click', () => {
            nameDisplay.classList.add('hidden');
            editNameForm.classList.remove('hidden');
            novoNomeInput.focus();
        });

        // Esconde o formulário de edição e exibe o nome
        cancelEditBtn.addEventListener('click', () => {
            nameDisplay.classList.remove('hidden');
            editNameForm.classList.add('hidden');
            nameError.classList.add('hidden');
            novoNomeInput.value = "<?= htmlspecialchars($nome ?? '') ?>"; // Restaura o valor original
        });

        // Valida o nome antes de enviar o formulário
        function validateName() {
            if (novoNomeInput.value.trim().length < 4) {
                nameError.classList.remove('hidden');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
