/**
 * Script pour l'identification du contribuable via QR Code ou Saisie manuelle
 * Auteur: Antigravity
 */
document.addEventListener('DOMContentLoaded', function() {
    const readerElement = document.getElementById('reader');
    if (!readerElement) return;

    // Configuration du lecteur QR
    const html5QrCode = new Html5Qrcode("reader");
    const config = { fps: 10, qrbox: { width: 250, height: 250 } };
    let isScanning = true;

    // Démarrage de la caméra
    const startScanner = () => {
        html5QrCode.start({ facingMode: "environment" }, config, onScanSuccess)
            .catch(err => {
                console.error("Camera fail:", err);
                readerElement.innerHTML = `
                    <div class="p-4 text-center">
                        <i class="fas fa-exclamation-triangle text-warning mb-2 h2"></i>
                        <p class="mb-0 small">Caméra non détectée ou permission refusée. Veuillez utiliser la saisie manuelle.</p>
                    </div>
                `;
            });
    };

    // Callback en cas de succès du scan
    function onScanSuccess(decodedText) {
        if (!isScanning) return;
        isScanning = false;

        // Feedback visuel
        document.querySelector('.qr-scanner-container')?.classList.add('border-success');
        
        // Extraction du numéro de commerce si le QR code contient de multiples informations
        let numCommerceToSubmit = decodedText;
        if (decodedText.includes('Numéro commerce:')) {
            const match = decodedText.match(/Numéro commerce:\s*([^\n]+)/);
            if (match && match[1]) {
                numCommerceToSubmit = match[1].trim();
            }
        }
        
        html5QrCode.stop().then(() => {
            // Remplir et soumettre le formulaire caché
            const searchForm = document.getElementById('qr-search-form');
            const numCommerceInput = document.getElementById('qr-num-commerce');
            
            if (searchForm && numCommerceInput) {
                numCommerceInput.value = numCommerceToSubmit;
                searchForm.submit();
            }
        }).catch(err => {
            console.error(err);
            // Fallback: soumission forcée
            const numCommerceInput = document.getElementById('qr-num-commerce');
            if (numCommerceInput) {
                numCommerceInput.value = numCommerceToSubmit;
                document.getElementById('qr-search-form')?.submit();
            }
        });
    }

    // Initialisation
    startScanner();

    // Gestion du switch d'onglets
    document.getElementById('qr-tab')?.addEventListener('shown.bs.tab', () => {
        isScanning = true;
        startScanner();
    });
    
    document.getElementById('manual-tab')?.addEventListener('shown.bs.tab', () => {
        isScanning = false;
        html5QrCode.stop().catch(e => console.log('Scanner stopped'));
    });
});
