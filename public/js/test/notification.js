/* globals Toaster */

/**
 * Display a notification.
 *
 * @param {string} type - the message type.
 * @param {string} title - the message title.
 * @param {Object} options - the custom options.
 */
function notify(type, title, options) {
    'use strict';
    // get random text
    const $position = $('#position');
    const url = $position.data('random');
    const data = {
        'paragraphs': $('#paragraphs').intVal()
    };
    $.getJSON(url, data, function (response) {
        if (response.result && response.content) {
            Toaster.notify(type, response.content, title, options);
        } else {
            const message = $position.data('failure');
            Toaster.danger(message, $('.card-title').text(), options);
        }
    }).fail(function () {
        const message = $position.data('failure');
        Toaster.danger(message, $('.card-title').text(), options);
    });
}

/**
 * Display a random notification.
 */
function random() {
    'use strict';
    const button = $('.btn-notify').toArray().randomElement();
    $(button).trigger('click');
}

/**
 * Document ready function
 */
$(function () {
    'use strict';
    // default options
    const options = {
        dataset: '#flashes',
        onHide: function (settings) {
            window.console.log(JSON.stringify(settings, null, 4));
        }
    };

    // handle notify button click
    $('.btn-notify').on('click', function () {
        // update options
        options.dataset = '.card-header';
        options.icon = $('#icon').isChecked();
        options.title = $('#title').isChecked();
        options.position = $('#position').val();
        options.timeout = $('#timeout').intVal();
        options.progress = $('#progress').intVal();
        options.autohide = $('#autohide').isChecked();
        options.displayClose = $('#close').isChecked();
        options.displaySubtitle = $('#subtitle').isChecked();
        options.subtitle = options.displaySubtitle ? $('#flashes').data('subtitle') : null;

        // notify
        const type = $(this).data('type');
        const title = options.title ? $(this).text() : null;
        notify(type, title, options);

        // update class
        const attribute = 'form-check form-check-inline form-switch form-check-option form-' + type;
        $('.form-check-option').attr('class', attribute);
    });

    // set default values
    $('.btn-default').on('click', function () {
        let changed = false;
        $('.card-body [data-default]').each(function () {
            const $this = $(this);
            const value = $this.data('default');
            if ($this.is(':checkbox')) {
                if ($this.isChecked() !== value) {
                    $this.setChecked(value);
                    changed = true;
                }
            } else {
                if ($this.val() !== String(value)) {
                    $this.val(value);
                    changed = true;
                }
            }
        });
        if (changed) {
            random();
        }
    });

    // display a notification when a value changes
    $('#position, #timeout, #progress, #paragraphs, .form-check-input-option').on('input', function () {
        random();
        const $this = $(this);
        if ($this.is(('#autohide'))) {
            $('#close').toggleDisabled(!$this.isChecked());
        }
    });

    // popover
    $('button[data-type][data-bs-toggle="popover"]').popover();

    // first notification
    random();

    // theme
    initThemeButtons();
});
