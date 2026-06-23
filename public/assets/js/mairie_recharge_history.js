/**
 * Script pour le tableau de bord financier - Historique des rechargements
 * Auteur: Antigravity
 */
document.addEventListener('DOMContentLoaded', function() {
    const tableId = '#rechargeHistoryTable';
    const tableElement = document.querySelector(tableId);

    // Gardien : le tableau doit exister sur la page
    if (!tableElement) return;

    /**
     * Initialisation du DataTable
     * Le script récupère l'URL AJAX via une variable globale ou un attribut data
     */
    const table = $(tableId).DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: typeof RECHARGE_HISTORY_AJAX_URL !== 'undefined' ? RECHARGE_HISTORY_AJAX_URL : '',
            data: function (d) {
                // Envoi des paramètres de filtrage vers le serveur (Laravel)
                d.agent_id = $('#agent_id').val();
                d.date_start = $('#date_start').val();
                d.date_end = $('#date_end').val();
            }
        },
        columns: [
            { data: 'created_at', name: 'created_at' },
            { data: 'reference', name: 'reference' },
            { data: 'agent_name', name: 'agent_name' },
            { data: 'commercant_name', name: 'commercant_name' },
            { data: 'num_commerce', name: 'num_commerce' },
            { data: 'mode_paiement', name: 'mode_paiement' },
            { data: 'montant', name: 'montant', className: 'text-end' }
        ],
        language: {
            url: "//cdn.datatables.net/plug-ins/1.10.25/i18n/French.json"
        },
        order: [[0, 'desc']],
        pageLength: 25,
        dom: '<"d-flex justify-content-between p-3"lf>rt<"d-flex justify-content-between p-3"ip>',
        responsive: true
    });

    /**
     * Rechargement manuel du tableau lors de la soumission du formulaire de filtrage
     */
    $('#filter-form').on('submit', function(e) {
        e.preventDefault();
        table.ajax.reload();
    });
});
