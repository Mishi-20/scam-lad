<?php
// Inicia la sesión
session_start();

// Verifica si la variable de sesión del usuario existe
if (!isset($_SESSION['user_id'])) {
    // Si no está autenticado, redirige al login.html
    header("Location: login.html?error=" . urlencode("Debes iniciar sesión para acceder a esta página."));
    exit();
}

// Si llega aquí, el usuario está autenticado.
$user_name = $_SESSION['user_name'] ?? 'Usuario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scam LAD - Panel de Control</title>
</head>
<body>
    <h1>Bienvenido, <?php echo htmlspecialchars($user_name); ?></h1>
    <p>Este es tu panel de control seguro.</p>
    
    <br>
    <br>
    <h1>TDM51</h1>
    
    <p><a href="logout.php">Cerrar Sesión</a></p>
</body>
<style>
/* Estilos Flotantes */
.chatbot-button {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background-color: #c00000;
    color: white;
    padding: 15px 20px;
    border-radius: 30px;
    cursor: pointer;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    z-index: 1000;
}
.chatbot-window {
    position: fixed;
    bottom: 80px;
    right: 20px;
    width: 350px;
    height: 450px;
    background-color: #fff;
    border: 1px solid #ccc;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
    display: none; /* Inicialmente oculto */
    flex-direction: column;
    z-index: 1000;
}
/* Área de Mensajes */
.messages-container {
    flex-grow: 1;
    overflow-y: auto;
    padding: 15px;
    background-color: #f7f7f7;
}
.message {
    padding: 8px 12px;
    margin-bottom: 10px;
    border-radius: 15px;
    max-width: 80%;
}
.user {
    background-color: #c00000;
    color: white;
    margin-left: auto;
    border-bottom-right-radius: 5px;
}
.ai {
    background-color: #eee;
    color: #333;
    margin-right: auto;
    border-bottom-left-radius: 5px;
}
.ai.loading {
    font-style: italic;
    opacity: 0.7;
}
/* Área de Input */
.input-area {
    display: flex;
    padding: 10px;
    border-top: 1px solid #ddd;
}
#chat-input {
    flex-grow: 1;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 5px;
    margin-right: 10px;
}
.input-area button {
    background-color: #007bff;
    color: white;
    border: none;
    border-radius: 5px;
    padding: 10px 15px;
    cursor: pointer;
}
</style>

<div class="chatbot-button" onclick="toggleChat()">Chat Asistente</div>

<div class="chatbot-window" id="chatbot-window" style="display: none;">
    <div class="messages-container" id="messages-container">
        <div class="message ai">Hola, soy ScamBot, el asistente virtual de Scam LAD. ¿Cómo puedo ayudarte hoy?</div>
    </div>
    <div class="input-area">
        <input type="text" id="chat-input" placeholder="Escribe tu pregunta..." onkeypress="if(event.key === 'Enter') sendMessage()">
        <button onclick="sendMessage()">Enviar</button>
    </div>
</div>

<script>
function toggleChat() {
    const chatWindow = document.getElementById('chatbot-window');
    chatWindow.style.display = chatWindow.style.display === 'flex' ? 'none' : 'flex';
    if (chatWindow.style.display === 'flex') {
        document.getElementById('chat-input').focus();
    }
}

async function sendMessage() {
    const input = document.getElementById('chat-input');
    const messageText = input.value.trim();
    if (!messageText) return;

    // 1. Mostrar mensaje del usuario
    displayMessage(messageText, 'user');
    input.value = '';

    // 2. Mostrar indicador de carga de la IA
    const loadingMessage = displayMessage('ScamBot está escribiendo...', 'ai loading');
    
    try {
        // 3. Enviar la pregunta al Backend (chat_process.php)
        const response = await fetch('chat_process.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ prompt: messageText })
        });

        const data = await response.json();
        
        // 4. Procesar y actualizar la respuesta
        if (response.ok && data.response) {
            updateMessage(loadingMessage, data.response, 'ai');
        } else {
             // Manejar errores devueltos por chat_process.php
            const errorMessage = data.error || 'Lo siento, ha ocurrido un error al comunicarme con la IA.';
            updateMessage(loadingMessage, errorMessage, 'ai error');
        }

    } catch (error) {
        console.error('Error de red/conexión:', error);
        updateMessage(loadingMessage, 'Error de conexión. Verifica el servidor.', 'ai error');
    }
}

// Funciones auxiliares para la interfaz (Mantenidas del plan anterior)
function displayMessage(text, type) {
    const container = document.getElementById('messages-container');
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${type}`;
    // Usamos innerHTML para permitir saltos de línea y formateo básico si la IA lo usa
    messageDiv.innerHTML = text.replace(/\n/g, '<br>'); 
    container.appendChild(messageDiv);
    container.scrollTop = container.scrollHeight; 
    return messageDiv;
}

function updateMessage(element, text, newType) {
    element.className = `message ${newType}`;
    element.innerHTML = text.replace(/\n/g, '<br>');
    document.getElementById('messages-container').scrollTop = document.getElementById('messages-container').scrollHeight;
}
</script>
</html>