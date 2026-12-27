// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * palette module of the Smart Notice Board block.
 *
 * @module     block_smartnoticeboard/palette
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

export const init = () => {
  const input = document.querySelector('input[name="palette"]');
  const buttons = Array.from(document.querySelectorAll('.snb-swb'));
  if (!input || !buttons.length) {
    return;
  }
  const mark = () => buttons.forEach((button) => {
    const on = button.dataset.palette === input.value;
    button.classList.toggle('is-on', on);
    button.setAttribute('aria-checked', on ? 'true' : 'false');
  });
  buttons.forEach((button) => button.addEventListener('click', () => {
    input.value = button.dataset.palette;
    mark();
  }));
  mark();
};
