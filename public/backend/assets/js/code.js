// Delete / confirm buttons in the admin and instructor panels.
// The links point at POST routes (deleting through a GET link let any page or
// prefetcher delete data), so after the SweetAlert confirmation we submit a
// small POST form carrying the CSRF token.
(function ($) {
    function postTo(url) {
        var token = $('meta[name="csrf-token"]').attr('content');
        var form = $('<form>', { method: 'POST', action: url, style: 'display:none' });
        form.append($('<input>', { type: 'hidden', name: '_token', value: token }));
        $('body').append(form);
        form.trigger('submit');
    }

    function confirmThen(link, options) {
        Swal.fire({
            title: 'Are you sure?',
            text: options.text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: options.button
        }).then(function (result) {
            if (result.isConfirmed) {
                postTo(link);
            }
        });
    }

    $(document).on('click', '#delete, .js-delete', function (e) {
        e.preventDefault();
        confirmThen($(this).attr('href'), { text: 'Delete This Data?', button: 'Yes, delete it!' });
    });

    $(document).on('click', '#confirm, .js-confirm', function (e) {
        e.preventDefault();
        confirmThen($(this).attr('href'), { text: 'Confirm This Data?', button: 'Yes, confirm it!' });
    });
})(jQuery);
