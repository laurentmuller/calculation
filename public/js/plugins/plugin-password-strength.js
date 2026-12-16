/**
 * Ready function
 */
$(function () {
    'use strict';

    // ----------------------------------------------
    // PasswordStrength public class definition
    // ----------------------------------------------
    const PasswordStrength = class {
        // -----------------------------
        // public functions
        // -----------------------------

        /**
         * Constructor
         *
         * @param {HTMLInputElement} element - the element to handle.
         * @param {Object|string} [options] - the plugin options.
         */
        constructor(element, options) {
            this.$element = $(element);
            this.options = $.extend(true, PasswordStrength.DEFAULTS, this.$element.data(), options);
            this.options.strength = Math.min(Math.max(this.options.strength ?? 0, 0), 4);
            if (this.options.url) {
                this._init();
            }
        }

        /**
         * Destructor.
         */
        destroy() {
            if (this.keyupProxy) {
                this.$element.off('keyup', this.keyupProxy);
            }
            this.$element.removeData(PasswordStrength.NAME);
        }

        // -----------------------------
        // private functions
        // -----------------------------

        /**
         * Initialize this plugin.
         * @private
         */
        _init() {
            const that = this;
            const options = that.options;
            const $container = that._findContainer(options);
            if (!$container) {
                return;
            }

            that.keyupProxy = function () {
                that.$element.updateTimer(() => that._onKeyup(), 250);
            }
            that.$element.on('keyup', that.keyupProxy);

            that.$progressContainer = that._findProgressContainer($container, options);
            that.$suggestionsLabel = that._findSuggestionsLabel($container, options);
            that.$verdictLabel = that._findVerdictLabel($container, options);
            if (that.$element.val()) {
                that._onKeyup();
            }
        }

        /**
         * Handles the key up event.
         * @private
         */
        _onKeyup() {
            const that = this;
            const options = that.options;
            /** @type {string} */
            const text = that.$element.val();
            if (!text.length) {
                that._handleResult(null);
                return;
            }

            // request values
            const request = {
                password: text,
                strength: options.strength,
                user: that._getInputValue(options.userField),
                email: that._getInputValue(options.emailField)
            };
            $.ajaxSetup({global: false});
            $.post(options.url, request, function (data) {
                if (options.debug) {
                    window.console.log(data);
                }
                that._handleResult(data);
            }).always(function () {
                $.ajaxSetup({global: true});
            });
        }

        /**
         * Handle post call.
         * @param {Object} data
         * @private
         */
        _handleResult(data) {
            // get verdict
            const verdict = this._getVerdict(data);
            // update UI
            if (this.$progressContainer) {
                const that = this;
                this.$progressContainer.find('.progress').each(function (index, element) {
                    that._toggleControl(index <= verdict.score, $(element));
                });
                this._toggleControl(verdict.result, this.$progressContainer);
            }
            if (this.$verdictLabel) {
                this.$verdictLabel.html(verdict.text);
                this._toggleControl(verdict.result, this.$verdictLabel);
            }
            if (this.$suggestionsLabel) {
                this.$suggestionsLabel.html(verdict.suggestions);
                this._toggleControl(verdict.suggestions !== '', this.$suggestionsLabel);
            }
        }

        /**
         * Toggle the control visibility
         * @param {boolean} show
         * @param {jQuery|any|null} $control
         * @private
         */
        _toggleControl(show, $control) {
            $control.toggleClass('d-none', !show);
        }

        /**
         * Convert the result to a verdict.
         *
         * @param {Object} data - the result.
         * @return {{result: boolean, score: number, text: string, suggestions: string}}
         * @private
         */
        _getVerdict(data) {
            // data?
            if (!data) {
                return {
                    result: false,
                    score: -1,
                    text: '',
                    suggestions: ''
                };
            }

            //29.11.1962
            let suggestions = data.suggestions || [];
            if (suggestions.length !== 0) {
                suggestions = `<ul class="mb-0"><li>${suggestions.join('</li><li>')}</li></ul>`;
            } else {
                suggestions = '';
            }

            // get values
            return {
                result: true,
                text: data.score.text,
                score: data.score.value,
                suggestions: suggestions
            };
        }

        /**
         * Gets the UI container.
         *
         * @param {Object} options - the plugin options.
         * @return {jQuery|any} the UI container.
         * @private
         */
        _findContainer(options) {
            let $container = $(options.container);
            if (!$container || $container.length === 0) {
                $container = this.$element.parents('.input-group');
            }
            if (!$container || $container.length === 0) {
                return null;
            }
            return $container;
        }

        /**
         * Find the progress bars container.
         * @param {jQuery} $container - the UI container.
         * @param {Object} options - the plugin options.
         * @return {jQuery|null} the progress bar container or null if none found.
         * @private
         */
        _findProgressContainer($container, options) {
            if (!options.progressContainer) {
                return null;
            }
            const $progressContainer = $container.find(options.progressContainer) || options.progressContainer;
            if ($progressContainer && $progressContainer.length) {
                return $progressContainer;
            }
            return null;

        }

        /**
         * Find the verdict label
         *
         * @param {jQuery} $container - the UI container.
         * @param {Object} options - the plugin options.
         * @return {jQuery|any|null} the verdict label or null if none.
         * @private
         */
        _findVerdictLabel($container, options) {
            // option?
            if (!options.verdictLabel) {
                return null;
            }
            const $verdictLabel = $container.find(options.verdictLabel) || options.verdictLabel;
            if ($verdictLabel && $verdictLabel.length) {
                return $verdictLabel;
            }
            return null;
        }

        /**
         * Find the suggestions label
         *
         * @param {jQuery} $container - the UI container.
         * @param {Object} options - the plugin options.
         * @return {jQuery|any|null} the suggestions label or null if none.
         * @private
         */
        _findSuggestionsLabel($container, options) {
            if (!options.suggestionsLabel) {
                return null;
            }
            const $suggestionsLabel = $container.find(options.suggestionsLabel) || options.suggestionsLabel;
            if ($suggestionsLabel && $suggestionsLabel.length) {
                return $suggestionsLabel;
            }
            return null;
        }

        /**
         * Gets the content (value or text) of the given named element.
         *
         * @param {string} name
         * @return {string|null}
         * @private
         */
        _getInputValue(name) {
            if (name) {
                return $(name).val() || $(name).text().trim() || null;
            }
            return null;
        }
    };

    // -----------------------------
    // Default options
    // -----------------------------
    PasswordStrength.DEFAULTS = {
        // true to debug the result
        debug: false,

        // user field selector
        userField: null,

        // email field selector
        emailField: null,

        // parent container
        container: null,

        // the progress container
        progressContainer: null,

        // the label container to display verdict
        verdictContainer: null,

        // the label container to display suggestions
        suggestionsContainer: null,

        // the URL to validate the password
        url: null,

        // the minimum strength to validate the password
        strength: 0
    };

    /**
     * The plugin name.
     */
    PasswordStrength.NAME = 'bs.password-strength';

    // -----------------------------------
    // PasswordStrength plugin definition
    // -----------------------------------
    const oldPasswordStrength = $.fn.passwordStrength;
    $.fn.passwordStrength = function (options) { // jshint ignore:line
        return this.each(function () {
            const $this = $(this);
            if (!$this.data(PasswordStrength.NAME)) {
                const settings = typeof options === 'object' && options;
                $this.data(PasswordStrength.NAME, new PasswordStrength(this, settings));
            }
        });
    };
    $.fn.passwordStrength.Constructor = PasswordStrength;

    // ------------------------------------
    // PasswordStrength no conflict
    // ------------------------------------
    $.fn.passwordStrength.noConflict = function () {
        $.fn.passwordstrength = oldPasswordStrength;
        return this;
    };

});
