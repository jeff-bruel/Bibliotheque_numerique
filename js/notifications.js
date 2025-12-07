class NotificationSystem {
    constructor() {
        this.createOverlay();
    }

    createOverlay() {
        if (document.getElementById('notification-overlay')) return;
        
        const overlay = document.createElement('div');
        overlay.id = 'notification-overlay';
        overlay.className = 'notification-overlay';
        overlay.innerHTML = `
            <div class="notification-modal" id="notification-modal">
                <div class="notification-icon" id="notification-icon"></div>
                <div class="notification-title" id="notification-title"></div>
                <div class="notification-message" id="notification-message"></div>
                <div class="notification-buttons" id="notification-buttons"></div>
            </div>
        `;
        document.body.appendChild(overlay);
        
        // Fermer en cliquant sur l'overlay
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                this.hide();
            }
        });
    }

    show(type, title, message, buttons = null) {
        const overlay = document.getElementById('notification-overlay');
        const icon = document.getElementById('notification-icon');
        const titleEl = document.getElementById('notification-title');
        const messageEl = document.getElementById('notification-message');
        const buttonsEl = document.getElementById('notification-buttons');

        // Configuration des icônes selon l'image
        const icons = {
            success: '✓',
            error: '✕',
            warning: '⚠',
            info: 'ℹ',
            confirm: '?'
        };

        icon.className = `notification-icon ${type}`;
        icon.textContent = icons[type] || icons.info;
        titleEl.textContent = title;
        messageEl.textContent = message;

        // Gestion des boutons
        if (buttons) {
            buttonsEl.innerHTML = '';
            buttons.forEach(button => {
                const btn = document.createElement('button');
                btn.className = `notification-btn ${button.type || 'primary'}`;
                btn.textContent = button.text;
                btn.onclick = () => {
                    this.hide();
                    if (button.callback) button.callback();
                };
                buttonsEl.appendChild(btn);
            });
        } else {
            // Bouton OK par défaut comme dans l'image
            buttonsEl.innerHTML = '<button class="notification-btn primary" onclick="notifications.hide()">OK</button>';
        }

        overlay.style.display = 'flex';
        
        // Auto-hide pour success et info après 3 secondes
        if (type === 'success' || type === 'info') {
            setTimeout(() => this.hide(), 3000);
        }
    }

    hide() {
        const overlay = document.getElementById('notification-overlay');
        if (overlay) {
            overlay.style.display = 'none';
        }
    }

    success(title, message) {
        this.show('success', title, message);
    }

    error(title, message) {
        this.show('error', title, message);
    }

    warning(title, message) {
        this.show('warning', title, message);
    }

    info(title, message) {
        this.show('info', title, message);
    }

    confirm(title, message, callback) {
        this.show('confirm', title, message, [
            {
                text: 'Oui',
                type: 'primary',
                callback: callback
            },
            {
                text: 'Non',
                type: 'secondary',
                callback: null
            }
        ]);
    }
}

// Initialiser le système de notifications
const notifications = new NotificationSystem();