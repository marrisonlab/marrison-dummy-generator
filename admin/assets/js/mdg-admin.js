jQuery(document).ready(function($) {
    const generateForm = $('#fpg-generate-form');
    const generateButton = $('#fpg-generate-button');
    const deleteButton = $('#fpg-delete-button');
    const progressContainer = $('#fpg-progress-container');
    const progressBar = $('#fpg-progress-bar-inner');
    const progressText = $('#fpg-progress-text');
    const deleteStatus = $('#fpg-delete-status');

    generateForm.on('submit', function(e) {
        e.preventDefault();

        const totalAmount = parseInt($('#fpg-amount').val(), 10);
        if (isNaN(totalAmount) || totalAmount <= 0) {
            alert('Inserisci una quantità valida.');
            return;
        }

        const type = $('#fpg-type').val();
        const batchSize = 10;
        let createdCount = 0;

        generateButton.prop('disabled', true);
        deleteButton.prop('disabled', true);
        progressContainer.show();
        progressBar.css('width', '0%');
        progressText.text(`Creati 0 di ${totalAmount}...`);

        function generateBatch() {
            const remaining = totalAmount - createdCount;
            const currentBatchSize = Math.min(batchSize, remaining);

            if (currentBatchSize <= 0) {
                progressText.text(`Generazione completata! Creati ${totalAmount} elementi.`);
                generateButton.prop('disabled', false);
                deleteButton.prop('disabled', false);
                return;
            }

            $.ajax({
                url: fpg_ajax_obj.ajax_url,
                type: 'POST',
                data: {
                    action: 'fpg_generate_content',
                    nonce: fpg_ajax_obj.nonce,
                    type: type,
                    count: currentBatchSize
                },
                success: function(response) {
                    if (response.success) {
                        createdCount += response.data.created;
                        const progress = (createdCount / totalAmount) * 100;
                        progressBar.css('width', progress + '%');
                        progressText.text(`Creati ${createdCount} di ${totalAmount}...`);
                        generateBatch(); // Chiamata ricorsiva per il prossimo batch
                    } else {
                        alert('Si è verificato un errore durante la generazione.');
                        generateButton.prop('disabled', false);
                        deleteButton.prop('disabled', false);
                    }
                },
                error: function() {
                    alert('Errore AJAX. Controlla la console del browser.');
                    generateButton.prop('disabled', false);
                    deleteButton.prop('disabled', false);
                }
            });
        }

        generateBatch();
    });

    deleteButton.on('click', function() {
        if (!confirm('Sei sicuro di voler cancellare TUTTI i contenuti generati da questo plugin? L\'azione è irreversibile.')) {
            return;
        }

        deleteButton.prop('disabled', true);
        generateButton.prop('disabled', true);
        deleteStatus.text('Cancellazione in corso...').show();

        const deleteMedia = $('#fpg-delete-media').is(':checked');

        $.ajax({
            url: fpg_ajax_obj.ajax_url,
            type: 'POST',
            data: {
                action: 'fpg_delete_content',
                nonce: fpg_ajax_obj.nonce,
                delete_media: deleteMedia
            },
            success: function(response) {
                if (response.success) {
                    deleteStatus.text(`Cancellazione completata! Eliminati ${response.data.deleted} elementi.`).css('color', 'green');
                } else {
                    deleteStatus.text('Si è verificato un errore durante la cancellazione.').css('color', 'red');
                }
                deleteButton.prop('disabled', false);
                generateButton.prop('disabled', false);
            },
            error: function() {
                deleteStatus.text('Errore AJAX. Controlla la console del browser.').css('color', 'red');
                deleteButton.prop('disabled', false);
                generateButton.prop('disabled', false);
            }
        });
    });
});
