/**
 * Ready function
 */
$(function () {
    'use strict';

    /**
     * -------------- jQuery Extensions --------------
     */
    $.fn.extend({
        /**
         * Initialize the show/hide password.
         */
        togglePassword: function () {
            return this.each(function () {
                /** @var {jQuery|any} */
                const $element = $(this);
                const $button = $element.siblings('.btn-password');
                if (!$button.length) {
                    return true;
                }
                const $icon = $button.find('i');
                $button.on('click', function (e) {
                    e.stopPropagation();
                    if ($element.prop('type') === 'password') {
                        $element.prop('type', 'text');
                        $icon.attr('class', $element.data('hide-icon'));
                        $button.attr('title', $element.data('hide-title'));
                    } else {
                        $element.prop('type', 'password');
                        $icon.attr('class', $element.data('show-icon'));
                        $button.attr('title', $element.data('show-title'));
                    }
                    $element.selectFocus();
                });
            });
        },

        /**
         * Initialize the password strength.
         *
         * @param {Object} [options] - The options.
         */
        initPasswordStrength: function (options) {
            return this.each(function () {
                const $element = $(this);
                const settings = $.extend(true, {
                    // debug: true,
                    container: $element.parents('.form-group'),
                    progressContainer: '.password-strength-container',
                    verdictLabel: '.password-strength-verdict',
                    suggestionsLabel: '.password-strength-suggestions'
                }, options);
                $element.passwordStrength(settings);
            });
        }
    });

    // update password types
    $('input:password').togglePassword();
});
