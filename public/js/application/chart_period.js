/**
 * Document loaded
 */
(() => {
    'use strict'

    /** @type {?Number} */
    let startIndex = null;
    /** @type {?Number} */
    let endIndex = null;
    /** @type {NodeListOf<HTMLButtonElement>} */
    const buttons = document.querySelectorAll('.btn-month');
    /** @type {HTMLInputElement} */
    const fromInput = document.getElementById('month_range_from');
    /** @type {HTMLInputElement} */
    const toInput = document.getElementById('month_range_to');
    /** {HTMLElement} */
    const months = document.getElementById('months');

    /** @param {HTMLElement} button */
    const displayButton = (button) => {
        const parent = button.closest('.month-container');
        while (button != null && button !== parent) {
            button.scrollIntoView({
                block: 'nearest',
            });
            button = button.parentElement;
        }
    }

    /**
     * @param {HTMLButtonElement} button
     * @return {number}
     */
    const getIndex = (button) => Number.parseInt(button.dataset.index, 10);

    /**
     * @param {number} value
     */
    const updateMonths = (value) => months.textContent = months.dataset.text.replace('0', String(value));

    /**
     * @param {HTMLButtonElement} button
     */
    const displayYear = (button) => {
        const year = button.dataset.value;
        const filteredButtons = Array.from(buttons)
            .filter(button => button.dataset.year === year);
        if (filteredButtons.length) {
            const startButton = filteredButtons[0];
            const endButton = filteredButtons[filteredButtons.length - 1];
            startIndex = getIndex(startButton);
            endIndex = getIndex(endButton);
            displayButton(startButton);
            displayButton(endButton);
            updateUI();
        }
    }

    /**
     * @param {HTMLButtonElement} button
     */
    const displayMonth = (button) => {
        const months = Number.parseInt(button.dataset.value, 10);
        const startButton = buttons[Math.max(0, buttons.length - months)];
        const endButton = buttons[buttons.length - 1];
        startIndex = getIndex(startButton);
        endIndex = getIndex(endButton);
        displayButton(startButton);
        displayButton(endButton);
        updateUI();
    }

    const updateUI = () => {
        buttons.forEach((button, index) => {
            button.classList.remove('active', 'bg-body-secondary');
            if (startIndex !== null && endIndex === null) {
                if (index === startIndex) {
                    button.classList.add('active');
                    fromInput.value = button.dataset.min;
                    toInput.value = button.dataset.max;
                }
                updateMonths(1);
            } else if (startIndex !== null && endIndex !== null) {
                const min = Math.min(startIndex, endIndex);
                const max = Math.max(startIndex, endIndex);
                if (index === min || index === max) {
                    button.classList.add('active');
                } else if (index > min && index < max) {
                    button.classList.add('bg-body-secondary');
                }
                if (index === min) {
                    fromInput.value = button.dataset.min;
                } else if (index === max) {
                    toInput.value = button.dataset.max;
                }
                updateMonths(max - min + 1);
            }
        });
    }

    const updateFromSelection = () => {
        startIndex = endIndex = null;
        const startValue = fromInput.value;
        const startButton = Array.from(buttons)
            .find(button => button.dataset.min === startValue);
        if (startButton) {
            startIndex = getIndex(startButton);
            displayButton(startButton);
        }
        const endValue = toInput.value;
        const endButton = Array.from(buttons)
            .find(button => button.dataset.max === endValue);
        if (endButton) {
            endIndex = getIndex(endButton);
            displayButton(endButton);
        }
        updateUI();
    }

    // buttons selection
    buttons.forEach((button, index) => {
        button.dataset.index = String(index);
        button.addEventListener('click', () => {
            displayButton(button);
            const clickedIndex = getIndex(button);
            // start a new range if none exists or if a full range was already completed
            if (startIndex === null || endIndex !== null) {
                startIndex = clickedIndex;
                endIndex = null;
            } else {
                // complete the range
                endIndex = clickedIndex;
            }
            updateUI();
        });
    });

    // years selection
    document.querySelectorAll('.dropdown-item-year').forEach((button) => {
        button.addEventListener('click', () => displayYear(button));
    });

    // months selection
    document.querySelectorAll('.dropdown-item-month').forEach((button) => {
        button.addEventListener('click', () => displayMonth(button));
    });

    updateFromSelection();
})()

/**
 * Ready function
 */
$(function () {
    'use strict';
    $('#edit-form').initValidator({
        showModification: false
    });
});
