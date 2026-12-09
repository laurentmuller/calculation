/**
 * Ready function
 */
$(function () {
    'use strict';
    $('[data-bs-toggle="popover"]').popover({
        html: true,
        delay: 150,
        trigger: 'hover',
        placement: 'top',
        fallbackPlacements: ['top', 'bottom', 'right', 'left'],
        customClass: 'popover-primary popover-table popover-w-100',
        content: function (e) {
            const content = $(e).data("content");
            return $(content);
        },
    });
});
