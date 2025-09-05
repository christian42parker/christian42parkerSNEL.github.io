document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.querySelector('.login-form');
    const paNumberInput = document.getElementById('pa_number');
    const loginBtn = document.querySelector('.login-btn');
    
    // Validation en temps réel
    paNumberInput.addEventListener('input', function() {
        const value = this.value.trim();
        const formGroup = this.closest('.form-group');
        
        // Supprimer les classes de validation précédentes
        formGroup.classList.remove('error', 'success');
        
        if (value.length > 0) {
            // Validation basique du format PA
            if (value.match(/^PA\d{3}$/i)) {
                formGroup.classList.add('success');
            } else if (value.length >= 3) {
                formGroup.classList.add('error');
            }
        }
    });
    
    // Gestion de la soumission du formulaire
    loginForm.addEventListener('submit', function(e) {
        const paNumber = paNumberInput.value.trim();
        
        if (!paNumber) {
            e.preventDefault();
            showError('Veuillez saisir votre numéro PA');
            return;
        }
        
        // Afficher l'état de chargement
        showLoading(true);
    });
    
    // Fonction pour afficher les erreurs
    function showError(message) {
        // Supprimer les messages d'erreur existants
        const existingError = document.querySelector('.error-message');
        if (existingError) {
            existingError.remove();
        }
        
        // Créer un nouveau message d'erreur
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.innerHTML = `
            <span class="error-icon">⚠️</span>
            ${message}
        `;
        
        // Insérer le message avant le formulaire
        loginForm.parentNode.insertBefore(errorDiv, loginForm);
        
        // Faire défiler vers le message d'erreur
        errorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    
    // Fonction pour afficher l'état de chargement
    function showLoading(loading) {
        const container = document.querySelector('.login-container');
        
        if (loading) {
            container.classList.add('loading');
            loginBtn.textContent = 'Connexion en cours...';
            loginBtn.disabled = true;
        } else {
            container.classList.remove('loading');
            loginBtn.textContent = 'Se connecter';
            loginBtn.disabled = false;
        }
    }
    
    // Formatage automatique du numéro PA
    paNumberInput.addEventListener('input', function() {
        let value = this.value.toUpperCase();
        
        // Supprimer tous les caractères non alphanumériques
        value = value.replace(/[^A-Z0-9]/g, '');
        
        // Limiter à 5 caractères (PA + 3 chiffres)
        if (value.length > 5) {
            value = value.substring(0, 5);
        }
        
        // Ajouter automatiquement "PA" si l'utilisateur commence à taper des chiffres
        if (value.length > 0 && !value.startsWith('PA')) {
            if (/^\d/.test(value)) {
                value = 'PA' + value;
            }
        }
        
        this.value = value;
    });
    
    // Focus automatique sur le champ PA
    paNumberInput.focus();
    
    // Gestion des touches clavier
    document.addEventListener('keydown', function(e) {
        // Soumettre le formulaire avec Entrée
        if (e.key === 'Enter' && document.activeElement === paNumberInput) {
            loginForm.dispatchEvent(new Event('submit'));
        }
    });
    
    // Animation d'entrée
    setTimeout(function() {
        document.querySelector('.login-card').style.opacity = '1';
        document.querySelector('.login-card').style.transform = 'translateY(0)';
    }, 100);
});

// Styles CSS pour les animations (à ajouter au CSS)
const style = document.createElement('style');
style.textContent = `
    .login-card {
        opacity: 0;
        transform: translateY(20px);
        transition: all 0.3s ease-out;
    }
    
    .form-group {
        transition: all 0.2s ease;
    }
    
    .error-message {
        animation: slideDown 0.3s ease-out;
    }
    
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(style);