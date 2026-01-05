document.addEventListener('DOMContentLoaded', () => {
    const messageDisplay = document.getElementById('message-display');
    const chatForm = document.getElementById('chat-form');
    const messageInput = document.getElementById('message-input');
    const typingIndicator = document.getElementById('typing-indicator');
    const scrollContainer = document.getElementById('scroll-container');

    // 1. Initialisation Audio
    const notificationSound = new Audio('discord_sound.mp3?v=' + Date.now());
    notificationSound.volume = 0.5;

    let originalTitle = document.title;
    let notificationInterval = null;

    let messages = JSON.parse(localStorage.getItem('ma_conversation')) || [];

    // --- NOUVELLE FONCTION : EFFACER L'HISTORIQUE ---
    window.clearHistory = function() {
        if (confirm("Voulez-vous vraiment supprimer tous les messages ?")) {
            messages = [];
            localStorage.removeItem('ma_conversation');
            saveAndRender();
        }
    };

    function startTabNotification() {
        if (notificationInterval) return;
        notificationInterval = setInterval(() => {
            document.title = document.title === originalTitle ? "(!) Nouveau message" : originalTitle;
        }, 1000);
        window.addEventListener('mousemove', stopTabNotification, { once: true });
        window.addEventListener('click', stopTabNotification, { once: true });
    }

    function stopTabNotification() {
        clearInterval(notificationInterval);
        notificationInterval = null;
        document.title = originalTitle;
    }

    function saveAndRender() {
        localStorage.setItem('ma_conversation', JSON.stringify(messages));
        if (!messageDisplay) return;

        // Bouton effacer (on l'ajoute dynamiquement ou on le laisse en HTML)
        const clearBtnHTML = `
            <div class="flex justify-end p-2">
                <button onclick="clearHistory()" class="text-xs text-gray-500 hover:text-red-400 transition">
                    Effacer l'historique
                </button>
            </div>
        `;

        messageDisplay.innerHTML = clearBtnHTML + messages.map(msg => {
            const statusColor = msg.user === 'Guillaume' ? '#3ba55d' : '#747f8d';
            
            // --- SYSTÈME DE MENTION ---
            // Si le message contient "Remi", on ajoute une classe de surbrillance
            const isMentioned = msg.text.toLowerCase().includes('remi');
            const mentionClass = isMentioned ? 'bg-[#4e4a32] border-l-2 border-[#faa61a]' : '';

            return `
                <div class="flex items-start group hover:bg-[#32353b] -mx-4 px-4 py-1 relative ${mentionClass}">
                    <div class="relative flex-shrink-0 mr-4">
                        <img src="https://ui-avatars.com/api/?name=${msg.user}&background=${msg.user === 'Guillaume' ? '7289da' : '72767d'}&color=fff" 
                             class="w-10 h-10 rounded-full mt-0.5">
                        <div class="absolute bottom-0 right-0 w-3 h-3 rounded-full border-2 border-[#36393f]" 
                             style="background-color: ${statusColor};"></div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-baseline">
                            <span class="font-medium text-white">${msg.user}</span>
                            <span class="text-[10px] text-gray-400 ml-2">${msg.time}</span>
                        </div>
                        <p class="text-[#dcddde] leading-5 break-words">${msg.text}</p>
                    </div>
                </div>
            `;
        }).join('');

        if (scrollContainer) scrollContainer.scrollTop = scrollContainer.scrollHeight;
    }

    if (chatForm) {
        chatForm.addEventListener('submit', async (e) => {
            e.preventDefault(); 
            
            notificationSound.play().then(() => {
                notificationSound.pause();
                notificationSound.currentTime = 0;
            }).catch(() => {});

            const texte = messageInput.value.trim();
            if (texte === "") return;

            const userMsg = {
                id: Date.now(),
                user: "Remi",
                text: texte,
                time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
            };
            messages.push(userMsg);
            messageInput.value = "";
            saveAndRender();

            typingIndicator.classList.remove('invisible');

            try {
                const response = await fetch('./chat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ message: texte })
                });

                const data = await response.json();

                notificationSound.currentTime = 0;
                notificationSound.play().catch(e => console.log(e));
                startTabNotification();

                const aiMsg = {
                    id: Date.now() + 1,
                    user: "Guillaume",
                    text: data.reply || "Je n'ai pas compris...",
                    time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
                };
                
                messages.push(aiMsg);
                saveAndRender();

            } catch (error) {
                console.error("Erreur:", error);
            } finally {
                typingIndicator.classList.add('invisible');
            }
        });
    }

    saveAndRender();
});