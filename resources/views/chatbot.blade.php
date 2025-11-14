<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot Tư Vấn Điện Thoại</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .chat-box::-webkit-scrollbar {
            width: 8px;
        }

        .chat-box::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 10px;
        }

        .chat-box::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 10px;
        }

        .chat-box::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .loading-dots span {
            animation: blink 1.2s infinite;
            display: inline-block;
            margin: 0 1px;
            font-size: 1.5em;
            line-height: 0.5;
            vertical-align: middle;
            color: #4b5563;
            /* gray-700 */
        }

        .loading-dots span:nth-child(2) {
            animation-delay: 0.4s;
        }

        .loading-dots span:nth-child(3) {
            animation-delay: 0.8s;
        }

        @keyframes blink {

            0%,
            100% {
                opacity: 0.2;
            }

            50% {
                opacity: 1;
            }
        }

        /* Message entrance animation */
        @keyframes fadeInSlideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message-animated {
            animation: fadeInSlideUp 0.3s ease-out forwards;
        }
    </style>
</head>

<body
    class="bg-gradient-to-br from-indigo-500 via-purple-500 to-pink-500 flex items-center justify-center min-h-screen font-sans antialiased text-gray-800">

    <div
        class="chat-container bg-white shadow-3xl rounded-2xl overflow-hidden w-full max-w-md flex flex-col h-[650px] transform transition-all duration-300 hover:scale-105">
        <div
            class="chat-header bg-gradient-to-r from-blue-700 to-purple-800 text-white p-5 text-center relative shadow-md">
            <div class="flex items-center justify-center mb-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-indigo-300 mr-3 animate-pulse" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
                <h1 class="text-3xl font-extrabold tracking-tight drop-shadow-lg">AI Phone Advisor</h1>
            </div>
            <p class="text-sm opacity-90 font-light mt-1">Chat để tìm chiếc điện thoại hoàn hảo của bạn!</p>
        </div>

        <div class="chat-box flex-1 overflow-y-auto p-4 space-y-4 bg-gray-50" id="chatBox">
            {{-- Initial bot message --}}
            <div class="flex items-start space-x-3 message-animated">
                <div class="flex-shrink-0">
                    {{-- Bot Avatar --}}
                    <div class="w-9 h-9 rounded-full shadow-md p-1 bg-white flex items-center justify-center">
                        <svg class="w-7 h-7 text-blue-500" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z" />
                        </svg>
                    </div>
                </div>
                <div class="flex-1">
                    <div class="font-semibold text-gray-600 text-sm mb-0.5">AI Advisor <span
                            class="text-xs text-gray-400 font-normal ml-2">{{ now()->format('H:i') }}</span></div>
                    <div class="bg-blue-50 text-blue-800 p-3 rounded-xl max-w-[80%] shadow-sm">
                        Chào bạn! Tôi là trợ lý AI chuyên về điện thoại. Bạn đang tìm kiếm sản phẩm nào hay có câu hỏi
                        gì về điện thoại không?
                    </div>
                </div>
            </div>
        </div>

        <div class="chat-input flex p-4 bg-white border-t border-gray-100 shadow-inner">
            <input type="text" id="userMessage" placeholder="Gõ tin nhắn của bạn..."
                class="flex-grow p-3 border border-gray-300 rounded-full focus:outline-none focus:ring-2 focus:ring-blue-400 transition duration-200 ease-in-out text-gray-700 placeholder-gray-400 text-base shadow-sm mr-3">
            <button id="sendMessage"
                class="bg-blue-600 text-white px-6 py-3 rounded-full hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-white transition duration-200 ease-in-out font-semibold text-base flex items-center justify-center shadow-md hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                </svg>
                Gửi
            </button>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sendMessageBtn = document.getElementById('sendMessage');
            const userMessageInput = document.getElementById('userMessage');
            const chatBox = document.getElementById('chatBox');

            function scrollToBottom() {
                chatBox.scrollTo({
                    top: chatBox.scrollHeight,
                    behavior: 'smooth'
                });
            }

            function getCurrentTime() {
                const now = new Date();
                return now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
            }

            // Helper function to escape HTML for plain text messages
            function escapeHtml(text) {
                const map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return text.replace(/[&<>"']/g, function (m) { return map[m]; });
            }

            // Hiển thị tin nhắn người dùng
            function displayUserMessage(message) {
                const userMessageWrapper = document.createElement('div');
                userMessageWrapper.classList.add('flex', 'items-start', 'justify-end', 'space-x-3', 'message-animated');
                userMessageWrapper.innerHTML = `
                    <div class="flex-1 text-right">
                        <div class="font-semibold text-gray-600 text-sm mb-0.5">Bạn <span class="text-xs text-gray-400 font-normal ml-2">${getCurrentTime()}</span></div>
                        <div class="bg-blue-600 text-white p-3 rounded-xl max-w-[80%] ml-auto shadow-md">
                            ${escapeHtml(message)}
                        </div>
                    </div>
                    <div class="flex-shrink-0">
                        {{-- User Avatar --}}
                        <div class="w-9 h-9 rounded-full shadow-md p-1 bg-white flex items-center justify-center">
                            <svg class="w-7 h-7 text-gray-700" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" />
                            </svg>
                        </div>
                    </div>
                `;
                chatBox.appendChild(userMessageWrapper);
                scrollToBottom();
            }

            // Hiển thị tin nhắn bot
            function displayBotMessage(message) {
                const botMessageWrapper = document.createElement('div');
                botMessageWrapper.classList.add('flex', 'items-start', 'space-x-3', 'message-animated');
                botMessageWrapper.innerHTML = `
                    <div class="flex-shrink-0">
                        {{-- Bot Avatar --}}
                        <div class="w-9 h-9 rounded-full shadow-md p-1 bg-white flex items-center justify-center">
                            <svg class="w-7 h-7 text-blue-500" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z" />
                            </svg>
                        </div>
                    </div>
                    <div class="flex-1">
                        <div class="font-semibold text-gray-600 text-sm mb-0.5">AI Advisor <span class="text-xs text-gray-400 font-normal ml-2">${getCurrentTime()}</span></div>
                        <div class="bg-gray-100 text-gray-800 p-3 rounded-xl max-w-[80%] shadow-md">
                            ${message}
                        </div>
                    </div>
                `;
                chatBox.appendChild(botMessageWrapper);
                scrollToBottom();
            }

            function showBotTyping() {
                const typingIndicatorWrapper = document.createElement('div');
                typingIndicatorWrapper.id = 'typing-indicator-wrapper';
                typingIndicatorWrapper.classList.add('flex', 'items-start', 'space-x-3', 'message-animated'); // Add animation
                typingIndicatorWrapper.innerHTML = `
                    <div class="flex-shrink-0">
                        {{-- Bot Avatar --}}
                        <div class="w-9 h-9 rounded-full shadow-md p-1 bg-white flex items-center justify-center">
                            <svg class="w-7 h-7 text-blue-500" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z" />
                            </svg>
                        </div>
                    </div>
                    <div class="flex-1">
                        <div class="font-semibold text-gray-600 text-sm mb-0.5">AI Advisor</div>
                        <div class="bg-gray-100 text-gray-800 p-3 rounded-xl max-w-[80%] shadow-md">
                            <div class="loading-dots flex items-center">
                                <span>.</span><span>.</span><span>.</span>
                            </div>
                        </div>
                    </div>
                `;
                chatBox.appendChild(typingIndicatorWrapper);
                scrollToBottom();
            }

            function hideBotTyping() {
                const typingIndicator = document.getElementById('typing-indicator-wrapper');
                if (typingIndicator) {
                    typingIndicator.remove();
                }
            }

            async function sendMessage() {
                const userMessage = userMessageInput.value.trim();
                if (userMessage === '') return;

                displayUserMessage(userMessage);
                userMessageInput.value = '';
                sendMessageBtn.disabled = true;

                showBotTyping();

                try {
                    const response = await fetch('{{ route('chatbot.send') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({ message: userMessage })
                    });

                    if (!response.ok) {
                        const errorText = await response.text();
                        throw new Error(`Server error: ${response.status} ${response.statusText} - ${errorText}`);
                    }

                    const data = await response.json();

                    hideBotTyping();
                    displayBotMessage(data.reply);

                } catch (error) {
                    console.error('Error:', error);
                    hideBotTyping();
                    displayBotMessage('Rất tiếc, có lỗi xảy ra. Vui lòng thử lại sau.');
                } finally {
                    sendMessageBtn.disabled = false;
                    userMessageInput.focus();
                }
            }

            sendMessageBtn.addEventListener('click', sendMessage);
            userMessageInput.addEventListener('keypress', function (e) {
                if (e.key === 'Enter') {
                    sendMessage();
                }
            });

            scrollToBottom();
        });
    </script>
</body>

</html>