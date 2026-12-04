/**
 * Update the number of months displayed.
 */
const updateMonths = ($from, $to) => {
    'use strict';
    const fromIndex = $from.filter(':checked').dataIndex();
    const toIndex = $to.filter(':checked').dataIndex();
    const months = toIndex - fromIndex + 1;
    $('#months').text($('#edit-form').data('months').replace('0', months));
}

/**
 * Ready function
 */
$(function () {
    'use strict';

    $.fn.extend({
        displayInViewPort: function () {
            return this.each(function () {
                let current = this;
                const parent = this.closest('.month-group-container');
                while (current != null && current !== parent) {
                    current.scrollIntoView({
                        block: 'nearest',
                    });
                    current = current.parentElement;
                }
            });
        },
        dataIndex: function () {
           return $(this).data('index');
        }
    });

    // validation
    const $form = $('#edit-form');
    $form.initValidator({
        showModification: false,
        // rules: {
        //     'month_range[to]': {
        //         greaterThanEqual: '#month_range_from'
        //     }
        // },
        // messages: {
        //     'month_range[to]': $form.data('error')
        // },
    });

    // update inputs
    const $from = $('[name="month_range[from]"]');
    const $to = $('[name="month_range[to]"]');
    $from.on('input', function () {
        const fromIndex = $from.filter(':checked').dataIndex();
        const toIndex = $to.filter(':checked').dataIndex();
        if (fromIndex > toIndex) {
            $to.eq(fromIndex).setChecked(true);
        }
        $('.btn-month:checked').displayInViewPort();
        updateMonths($from, $to);
    });
    $to.on('input', function () {
        const fromIndex = $from.filter(':checked').dataIndex();
        const toIndex = $to.filter(':checked').dataIndex();
        if (fromIndex > toIndex) {
            $from.eq(toIndex).setChecked(true);
        }
        $('.btn-month:checked').displayInViewPort();
        updateMonths($from, $to);
    });

    // predefined selection
    $('.dropdown-item-month').on('click', function () {
        const months = Number.parseInt($(this).data('value'));
        $to.eq($to.length - 1).setChecked(true)
            .displayInViewPort();
        $from.eq($to.length - months).setChecked(true)
            .displayInViewPort();
        updateMonths($from, $to);
    });

    // show selection
    $('.btn-month:checked').displayInViewPort();

    // update selection
    updateMonths($from, $to);
});
