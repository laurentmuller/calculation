/**
 * Document loaded
 */
(() => {
        'use strict'

        const ACTIVE_CLASS = 'btn-success';
        const DEFAULT_CLASS = 'btn-outline-secondary';
        const IN_RANGE_CLASS = 'btn-outline-success';

        /** @type {?Number} */
        let startIndex = null;
        /** @type {?Number} */
        let endIndex = null;
        /** @type {NodeListOf<HTMLButtonElement>} */
        const monthButtons = document.querySelectorAll('.btn-month');
        /** @type {HTMLInputElement} */
        const fromInput = document.getElementById('month_range_from');
        /** @type {HTMLInputElement} */
        const toInput = document.getElementById('month_range_to');
        /** {HTMLElement} */
        const monthsLabel = document.getElementById('months');

        /**
         * @param {HTMLButtonElement} button
         * @return {number}
         */
        const displayButton = (button) => {
            const index = Number.parseInt(button.dataset.index, 10)
            const parent = button.closest('.month-container');
            while (button != null && button !== parent) {
                button.scrollIntoView({
                    block: 'nearest',
                });
                button = button.parentElement;
            }
            return index;
        }

        /**
         * @param {HTMLButtonElement} button
         */
        const setButtonActive = (button) => {
            button.classList.remove(DEFAULT_CLASS)
            button.classList.add(ACTIVE_CLASS);
        }

        /**
         * @param {HTMLButtonElement} button
         */
        const setButtonInRange = (button) => {
            button.classList.remove(DEFAULT_CLASS)
            button.classList.add(IN_RANGE_CLASS);
        }

        /**
         * @param {HTMLButtonElement} button
         */
        const resetButton = (button) => {
            button.classList.remove(ACTIVE_CLASS, IN_RANGE_CLASS);
            button.classList.add(DEFAULT_CLASS);
        }

        /**
         * @param {number} months
         */
        const updateMonthsLabel = (months) => monthsLabel.textContent = monthsLabel.dataset.text.replace('{0}', String(months));

        /**
         * @param {HTMLButtonElement} button
         */
        const displayYear = (button) => {
            const year = button.dataset.value;
            const filteredButtons = Array.from(monthButtons)
                .filter(button => button.dataset.year === year);
            if (filteredButtons.length) {
                const startButton = filteredButtons[0];
                const endButton = filteredButtons[filteredButtons.length - 1];
                startIndex = displayButton(startButton);
                endIndex = displayButton(endButton);
                updateUI();
            }
        }

        /**
         * @param {HTMLButtonElement} button
         */
        const displayMonth = (button) => {
            const months = Number.parseInt(button.dataset.value, 10);
            const startButton = monthButtons[Math.max(0, monthButtons.length - months)];
            const endButton = monthButtons[monthButtons.length - 1];
            startIndex = displayButton(startButton);
            endIndex = displayButton(endButton);
            updateUI();
        }

        const updateUI = () => {
            const isStart = startIndex !== null && endIndex === null;
            const isRange = startIndex !== null && endIndex !== null;
            const min = isRange ? Math.min(startIndex, endIndex) : null;
            const max = isRange ? Math.max(startIndex, endIndex) : null;
            monthButtons.forEach((button, index) => {
                resetButton(button);
                if (isStart) {
                    if (index === startIndex) {
                        setButtonActive(button);
                        fromInput.value = button.dataset.min;
                        toInput.value = button.dataset.max;
                    }
                } else if (isRange) {
                    if (index === min) {
                        setButtonActive(button);
                        fromInput.value = button.dataset.min;
                    } else if (index === max) {
                        setButtonActive(button);
                        toInput.value = button.dataset.max;
                    } else if (index > min && index < max) {
                        setButtonInRange(button);
                    }
                }
            });
            if (isStart) {
                updateMonthsLabel(1);
            } else if (isRange) {
                updateMonthsLabel(max - min + 1);
            }
        }

        const updateFromSelection = () => {
            startIndex = endIndex = null;
            const startValue = fromInput.value;
            const startButton = Array.from(monthButtons)
                .find(button => button.dataset.min === startValue);
            if (startButton) {
                startIndex = displayButton(startButton);
                startButton.focus();
            }
            const endValue = toInput.value;
            const endButton = Array.from(monthButtons)
                .find(button => button.dataset.max === endValue);
            if (endButton) {
                endIndex = displayButton(endButton);
            }
            updateUI();
        }

        /**
         * @param {PointerEvent} e
         * @param {HTMLButtonElement} button
         */
        const buttonClick = (e, button) => {
            const index = displayButton(button);
            if (e.shiftKey || e.ctrlKey) {
                startIndex = Math.min(startIndex ?? index, index);
                endIndex = Math.max(endIndex ?? index, index);
            } else if (startIndex === null || endIndex !== null) {
                startIndex = index;
                endIndex = null;
            } else {
                endIndex = index;
            }
            updateUI();
        }

        /**
         * @param {KeyboardEvent} e
         * @param {HTMLButtonElement} button
         */
        const buttonKeyDown = (e, button) => {
            const maxIndex = monthButtons.length - 1;
            const oldIndex = Number.parseInt(button.dataset.index, 10)
            let newIndex = oldIndex;
            switch (e.key) {
                case 'Home':
                    newIndex = 0;
                    break;
                case 'End':
                    newIndex = maxIndex;
                    break;
                case 'ArrowUp':
                    newIndex = Math.max(0, oldIndex - 6);
                    break;
                case 'ArrowDown':
                    newIndex = Math.min(maxIndex, oldIndex + 6);
                    break;
                case 'ArrowLeft':
                    newIndex--;
                    break;
                case 'ArrowRight':
                    newIndex++;
                    break;
            }
            if (newIndex !== oldIndex && newIndex >= 0 && newIndex <= maxIndex) {
                button = Array.from(monthButtons)
                    .find(button => button.dataset.index === String(newIndex));
                if (button) {
                    if (e.shiftKey || e.ctrlKey) {
                        if (startIndex < newIndex) {
                            endIndex = displayButton(button);
                        } else {
                            startIndex = displayButton(button);
                        }
                    } else {
                        startIndex = endIndex = displayButton(button);
                    }
                    button.focus();
                    updateUI();
                }
            }
        }

        // buttons selection
        monthButtons.forEach((button, index) => {
            button.dataset.index = String(index);
            button.addEventListener('click', (e) => buttonClick(e, button));
            button.addEventListener('keydown', (e) => buttonKeyDown(e, button));
        });

        // years selection
        document.querySelectorAll('.link-year').forEach((button) => {
            button.addEventListener('click', () => displayYear(button));
        });

        // months selection
        document.querySelectorAll('.link-month').forEach((button) => {
            button.addEventListener('click', () => displayMonth(button));
        });

        updateFromSelection();
    }
)
()

/**
 * Ready function
 */
$(function () {
    'use strict';
    $('#edit-form').initValidator({
        showModification: false
    });
});
