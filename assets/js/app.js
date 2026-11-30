$(document).ready(function () {
    $('.js-search').on('keyup', function () {
        var keyword = $(this).val().toLowerCase();
        var target = $(this).data('target');
        $(target).find('tbody tr.data-row').each(function () {
            var text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(keyword) > -1);
        });
    });

    $('.js-confirm').on('submit', function (e) {
        var pesan = $(this).data('confirm') || 'Apakah Anda yakin ingin melanjutkan aksi ini?';
        if (!window.confirm(pesan)) {
            e.preventDefault();
        }
    });

    $('.js-lihat-foto').on('click', function () {
        var src = $(this).data('src');
        var nama = $(this).data('nama');
        $('#modalFotoJudul').text('Kartu Identitas: ' + nama);
        $('#modalFotoImg').attr('src', src);
        $('#modalFoto').fadeIn();
    });

    $('#tutupModalFoto').on('click', function () {
        $('#modalFoto').fadeOut();
    });

    $('#modalFoto').on('click', function (e) {
        if (e.target === this) {
            $('#modalFoto').fadeOut();
        }
    });

    $('#file_identitas').on('change', function () {
        var file = this.files && this.files[0];
        var label = $('#fileIdentitasName');
        if (file) {
            label.text(file.name);
            label.removeClass('text-muted');
        } else {
            label.text('Pilih berkas...');
            label.addClass('text-muted');
        }
    });
});
