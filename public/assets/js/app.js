$(function () {
    function afficherChamps() {
        var code = $('input[name="type_document_id"]:checked').data('code');

        $('.champs-type').each(function () {
            var visible = $(this).data('code') === code;

            $(this).toggle(visible);
            // Les champs « required » des types masques bloquaient l'envoi du formulaire
            // sans message visible : on les desactive (non valides, non envoyes).
            $(this).find('input, select, textarea').prop('disabled', !visible);
        });
    }

    $('input[name="type_document_id"]').on('change', afficherChamps);
    afficherChamps();
});
