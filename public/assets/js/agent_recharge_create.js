/**
 * Script pour le formulaire de recharge agent (Montants rapides et confirmation)
 * Auteur: Antigravity
 */
document.addEventListener('DOMContentLoaded', function() {
    const montantInput = document.getElementById('montant_input');
    const radioBtns = document.querySelectorAll('input[name="montant_radio"]');
    const confirmBox = document.getElementById('confirm-box');

    // Gardien : l'input montant doit exister sur la page
    if (!montantInput) return;

    /**
     * Liaison des boutons radios (montants rapides) avec l'input montant direct
     */
    radioBtns.forEach(btn => {
        btn.addEventListener('change', function() {
            if (this.checked) {
                montantInput.value = this.value;
                showConfirmation();
                
                // Animation légère sur l'input pour indiquer le changement
                montantInput.classList.add('is-valid');
                setTimeout(() => montantInput.classList.remove('is-valid'), 1000);
            }
        });
    });

    /**
     * Désactivation des boutons radios si l'utilisateur saisit un montant manuellement
     */
    montantInput.addEventListener('input', function() {
        radioBtns.forEach(btn => btn.checked = false);
        showConfirmation();
    });

    /**
     * Affiche ou cache l'alerte de confirmation en fonction de la validité du montant
     */
    function showConfirmation() {
        const montant = parseFloat(montantInput.value);
        if (!isNaN(montant) && montant >= 100) {
            confirmBox?.classList.remove('d-none');
        } else {
            confirmBox?.classList.add('d-none');
        }
    }
});
