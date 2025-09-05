document.addEventListener('DOMContentLoaded', function() {
    // Gestion des onglets
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Supprimer la classe active de tous les boutons et contenus
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Ajouter la classe active au bouton cliqué et au contenu correspondant
            this.classList.add('active');
            document.getElementById(targetTab).classList.add('active');
            
            // Sauvegarder l'onglet actif dans le localStorage
            localStorage.setItem('activeTab', targetTab);
        });
    });
    
    // Restaurer l'onglet actif depuis le localStorage
    const savedTab = localStorage.getItem('activeTab');
    if (savedTab) {
        const savedTabButton = document.querySelector(`[data-tab="${savedTab}"]`);
        const savedTabContent = document.getElementById(savedTab);
        
        if (savedTabButton && savedTabContent) {
            // Supprimer toutes les classes actives
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Activer l'onglet sauvegardé
            savedTabButton.classList.add('active');
            savedTabContent.classList.add('active');
        }
    }
    
    // Animation d'entrée pour les cartes
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease-out';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Gestion responsive du tableau
    const table = document.querySelector('.factures-table');
    if (table) {
        makeTableResponsive(table);
    }
    
    // Confirmation avant déconnexion
    const logoutBtn = document.querySelector('.logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            if (!confirm('Êtes-vous sûr de vouloir vous déconnecter ?')) {
                e.preventDefault();
            }
        });
    }
    
    // Mise à jour automatique de l'heure (si nécessaire)
    updateTimeElements();
    setInterval(updateTimeElements, 60000); // Mise à jour chaque minute
});

// Fonction pour télécharger le PDF
function downloadPDF(factureId) {
    // Afficher un indicateur de chargement
    const button = event.target.closest('.btn-download');
    const originalText = button.innerHTML;
    
    button.innerHTML = '<span class="download-icon">⏳</span> Génération...';
    button.disabled = true;
    
    // Créer un lien de téléchargement
    const link = document.createElement('a');
    link.href = `generate_pdf.php?facture_id=${factureId}`;
    link.download = `facture-${factureId}.pdf`;
    
    // Déclencher le téléchargement
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    // Restaurer le bouton après un délai
    setTimeout(() => {
        button.innerHTML = originalText;
        button.disabled = false;
    }, 2000);
    
    // Afficher une notification de succès
    showNotification('Téléchargement de la facture en cours...', 'success');
}

// Fonction pour afficher des notifications
function showNotification(message, type = 'info') {
    // Supprimer les notifications existantes
    const existingNotifications = document.querySelectorAll('.notification');
    existingNotifications.forEach(notification => notification.remove());
    
    // Créer la notification
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <span class="notification-icon">${getNotificationIcon(type)}</span>
        <span class="notification-message">${message}</span>
        <button class="notification-close" onclick="this.parentElement.remove()">×</button>
    `;
    
    // Ajouter les styles
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${getNotificationColor(type)};
        color: white;
        padding: 12px 16px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        display: flex;
        align-items: center;
        gap: 8px;
        z-index: 1000;
        animation: slideInRight 0.3s ease-out;
        max-width: 300px;
        font-size: 14px;
    `;
    
    // Ajouter au DOM
    document.body.appendChild(notification);
    
    // Supprimer automatiquement après 5 secondes
    setTimeout(() => {
        if (notification.parentElement) {
            notification.style.animation = 'slideOutRight 0.3s ease-out';
            setTimeout(() => notification.remove(), 300);
        }
    }, 5000);
}

// Fonctions utilitaires pour les notifications
function getNotificationIcon(type) {
    const icons = {
        success: '✅',
        error: '❌',
        warning: '⚠️',
        info: 'ℹ️'
    };
    return icons[type] || icons.info;
}

function getNotificationColor(type) {
    const colors = {
        success: '#48bb78',
        error: '#f56565',
        warning: '#ed8936',
        info: '#4299e1'
    };
    return colors[type] || colors.info;
}

// Fonction pour rendre le tableau responsive
function makeTableResponsive(table) {
    const wrapper = document.createElement('div');
    wrapper.className = 'table-responsive-wrapper';
    wrapper.style.cssText = `
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    `;
    
    table.parentNode.insertBefore(wrapper, table);
    wrapper.appendChild(table);
    
    // Ajouter des indicateurs de scroll sur mobile
    if (window.innerWidth <= 768) {
        wrapper.addEventListener('scroll', function() {
            const scrollLeft = this.scrollLeft;
            const scrollWidth = this.scrollWidth;
            const clientWidth = this.clientWidth;
            
            // Ajouter des ombres pour indiquer qu'il y a plus de contenu
            if (scrollLeft > 0) {
                this.classList.add('scroll-left');
            } else {
                this.classList.remove('scroll-left');
            }
            
            if (scrollLeft < scrollWidth - clientWidth - 1) {
                this.classList.add('scroll-right');
            } else {
                this.classList.remove('scroll-right');
            }
        });
    }
}

// Fonction pour mettre à jour les éléments de temps
function updateTimeElements() {
    const timeElements = document.querySelectorAll('[data-time]');
    timeElements.forEach(element => {
        const timestamp = element.getAttribute('data-time');
        if (timestamp) {
            element.textContent = formatRelativeTime(new Date(timestamp));
        }
    });
}

// Fonction pour formater le temps relatif
function formatRelativeTime(date) {
    const now = new Date();
    const diffInSeconds = Math.floor((now - date) / 1000);
    
    if (diffInSeconds < 60) {
        return 'Il y a quelques secondes';
    } else if (diffInSeconds < 3600) {
        const minutes = Math.floor(diffInSeconds / 60);
        return `Il y a ${minutes} minute${minutes > 1 ? 's' : ''}`;
    } else if (diffInSeconds < 86400) {
        const hours = Math.floor(diffInSeconds / 3600);
        return `Il y a ${hours} heure${hours > 1 ? 's' : ''}`;
    } else {
        return date.toLocaleDateString('fr-FR');
    }
}

// Ajouter les styles CSS pour les animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .notification-close {
        background: none;
        border: none;
        color: inherit;
        font-size: 18px;
        cursor: pointer;
        padding: 0;
        margin-left: auto;
    }
    
    .table-responsive-wrapper.scroll-left::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 10px;
        background: linear-gradient(to right, rgba(0,0,0,0.1), transparent);
        pointer-events: none;
        z-index: 1;
    }
    
    .table-responsive-wrapper.scroll-right::after {
        content: '';
        position: absolute;
        right: 0;
        top: 0;
        bottom: 0;
        width: 10px;
        background: linear-gradient(to left, rgba(0,0,0,0.1), transparent);
        pointer-events: none;
        z-index: 1;
    }
    
    .table-responsive-wrapper {
        position: relative;
    }
`;
document.head.appendChild(style);