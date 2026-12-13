$(function () {
    function afficherChamps() {
        var code = $('input[name="type_document_id"]:checked').data('code');

        $('.champs-type').each(function () {
            if ($(this).data('code') === code) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    }

    $('input[name="type_document_id"]').on('change', afficherChamps);
    afficherChamps();
});
