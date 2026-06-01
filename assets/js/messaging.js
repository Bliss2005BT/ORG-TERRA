/**
 * Messaging System - User and Admin Chat/Messaging
 */

(function () {
    'use strict';

    class ChatBox {
        constructor(formSelector, messagesSelector, isAdmin = false) {
            this.form = document.querySelector(formSelector);
            this.messagesContainer = document.querySelector(messagesSelector);
            this.isAdmin = isAdmin;

            if (!this.form || !this.messagesContainer) {
                return;
            }

            this.conversationId = parseInt(this.form.dataset.conversationId || '0', 10) || 0;
            this.sendEndpoint = this.form.dataset.sendEndpoint || this.form.dataset.endpoint || (this.isAdmin ? 'messages/send_message.php' : 'send_message.php');
            this.fetchEndpoint = this.form.dataset.fetchEndpoint || (this.isAdmin ? 'messages/fetch_messages.php' : 'fetch_messages.php');
            this.init();
        }

        init() {
            this.form.addEventListener('submit', (e) => this.handleSubmit(e));
            this.loadMessages();
            setInterval(() => this.loadMessages(), 5000);
        }

        handleSubmit(e) {
            e.preventDefault();

            const input = this.form.querySelector('.chatbox-input, textarea[name=\"message\"], input[name=\"message\"]');
            if (!input) return;
            const message = input.value.trim();
            const listingId = this.form.dataset.listingId;

            if (!message) return;

            this.sendMessage(message, listingId);
            input.value = '';
            input.focus();
        }

        sendMessage(message, listingId) {
            const formData = new FormData();
            formData.append('message', message);
            formData.append('conversation_id', this.conversationId);
            if (listingId) {
                formData.append('listing_id', listingId);
            }
            formData.append('csrf_token', this.getCsrfToken());

            fetch(this.sendEndpoint, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': this.getCsrfToken(),
                },
            })
                .then((response) => response.json())
                .then((data) => {
                    if (data.success) {
                        if (data.conversation_id) {
                            this.conversationId = parseInt(data.conversation_id, 10) || this.conversationId;
                        }
                        this.loadMessages();
                    }
                })
                .catch((error) => console.error('Error sending message:', error));
        }

        getCsrfToken() {
            const field = this.form ? this.form.querySelector('[name="csrf_token"]') : null;
            if (field && field.value) {
                return field.value;
            }

            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') || '' : '';
        }

        loadMessages() {
            const listingId = this.form.dataset.listingId;
            const conversationId = this.form.dataset.conversationId || this.conversationId || 0;
            const params = new URLSearchParams();
            if (conversationId) {
                params.append('conversation_id', conversationId);
            }
            if (listingId) {
                params.append('listing_id', listingId);
            }

            fetch(`${this.fetchEndpoint}?${params.toString()}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then((response) => response.json())
                .then((data) => {
                    if (data.success) {
                        if (data.conversation_id) {
                            this.conversationId = parseInt(data.conversation_id, 10) || this.conversationId;
                        }
                        this.renderMessages(data.messages || []);
                    }
                })
                .catch((error) => console.error('Error loading messages:', error));
        }

        renderMessages(messages) {
            if (!messages || messages.length === 0) {
                this.messagesContainer.innerHTML = '<div class="chatbox-welcome"><p>' + (this.isAdmin ? 'View and respond to user inquiries' : 'Start a conversation about this property') + '</p></div>';
                return;
            }

            this.messagesContainer.innerHTML = messages
                .map((msg) => this.createMessageElement(msg))
                .join('');

            this.messagesContainer.scrollTop = this.messagesContainer.scrollHeight;
        }

        createMessageElement(message) {
            const isUserMessage = message.sender_type === 'user';
            const messageClass = isUserMessage ? 'user-message' : 'admin-message';
            const senderName = message.sender_type === 'user' ? 'User' : 'Admin';
            const timestamp = this.formatTime(message.created_at);

            return `
                <div class="chat-message ${messageClass}">
                    <div class="chat-bubble">
                        ${this.escapeHtml(message.message)}
                    </div>
                    <div class="chat-timestamp">${senderName} · ${timestamp}</div>
                </div>
            `;
        }

        formatTime(timestamp) {
            if (!timestamp) return '';
            const date = new Date(timestamp);
            return date.toLocaleString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                hour12: true,
                month: 'short',
                day: 'numeric',
            });
        }

        escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            };
            return text.replace(/[&<>"']/g, (m) => map[m]);
        }
    }

    function initMessaging() {
        const forms = document.querySelectorAll('.chatbox-form');
        forms.forEach((form) => {
            const messagesSelector = form.dataset.messagesSelector || '#chatbox-messages';
            const adminMode = form.dataset.isAdmin === '1' || form.dataset.isAdmin === 'true';
            new ChatBox(`#${form.id}`, messagesSelector, adminMode);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMessaging);
    } else {
        initMessaging();
    }
})();
