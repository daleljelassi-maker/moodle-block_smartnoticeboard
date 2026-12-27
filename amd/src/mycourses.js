// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * mycourses module of the Smart Notice Board block.
 *
 * @module     block_smartnoticeboard/mycourses
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

export const init = () => {
  const board = document.querySelector('[data-snb-mc]');
  if (!board || board.dataset.placed) {
    return;
  }
  const anchor = document.querySelector('[data-block="myoverview"], .block_myoverview, [data-region="myoverview"]');
  const host = document.getElementById('region-main') || document.querySelector('[role="main"]');
  if (anchor && anchor.parentNode) {
    anchor.parentNode.insertBefore(board, anchor);
  } else if (host) {
    host.insertBefore(board, host.firstChild);
  } else {
    return;
  }
  board.dataset.placed = '1';
  board.classList.remove('d-none');
};
